<?php

declare(strict_types=1);

namespace AxolotlBucketLabs\DevTools\Build;

use AxolotlBucketLabs\DevTools\Support\ArtifactFile;
use AxolotlBucketLabs\DevTools\Support\Filesystem;
use AxolotlBucketLabs\DevTools\Support\HashAlgorithm;
use AxolotlBucketLabs\DevTools\Support\JsonLimits;
use AxolotlBucketLabs\DevTools\Support\Path;
use AxolotlBucketLabs\DevTools\Support\YamlReader;
use AxolotlBucketLabs\DevTools\Validation\PluginManifestReader;
use AxolotlBucketLabs\DevTools\Virion\VirionRequirement;
use AxolotlBucketLabs\DevTools\Virion\VirionVersionConstraint;
use function array_diff;
use function array_flip;
use function array_intersect_key;
use function array_is_list;
use function array_key_exists;
use function array_key_first;
use function array_keys;
use function array_push;
use function array_shift;
use function count;
use function file_get_contents;
use function hash;
use function in_array;
use function is_array;
use function is_bool;
use function is_file;
use function is_string;
use function json_decode;
use function json_encode;
use function ksort;
use function ltrim;
use function preg_match;
use function rtrim;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use function trim;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const SORT_STRING;

final class ComposerVirionPlan
{
	private const PACKAGE_NAME_PATTERN = '~^[a-z0-9][a-z0-9_.-]*/[a-z0-9][a-z0-9_.-]*$~D';
	private const GIT_COMMIT_REFERENCE_LENGTH = 40;

	public function usesClassmap(string $projectRoot) : bool
	{
		$path = $projectRoot . '/' . ArtifactFile::COMPOSER_MANIFEST;
		if (!is_file($path) || Filesystem::isLink($projectRoot)) {
			return false;
		}
		$autoload = $this->readJson($path)['autoload'] ?? [];
		return is_array($autoload) && isset($autoload['classmap']);
	}

	/** @return array<string, array<string, mixed>> */
	public function packages(string $projectRoot) : array
	{
		$path = $projectRoot . '/' . ArtifactFile::COMPOSER_MANIFEST;
		if (!is_file($path)) {
			return [];
		}
		if (DevToolsSelfPackaging::matchesProject($projectRoot)) {
			return [];
		}
		$composer = $this->readJson($path);
		$rootAutoload = $composer['autoload'] ?? [];
		$classmap = is_array($rootAutoload) && isset($rootAutoload['classmap']);
		if ($classmap) {
			$paths = $rootAutoload['classmap'];
			if (count($rootAutoload) !== 1 || !is_array($paths) || array_keys($paths) !== [0] || !is_string($paths[0]) || Path::normalizeRelative($paths[0]) !== 'src') {
				throw new BuildException('Root Composer classmap must declare only the src/ directory.');
			}
			$rootAutoload = [];
		}
		if (!is_array($rootAutoload) || array_diff(array_keys($rootAutoload), ['psr-4', 'psr-0']) !== []) {
			throw new BuildException('Root Composer autoload.files and other runtime bootstrap modes are unsupported. Axolotl-PM loads plugin classes from plugin.yml and src/.');
		}
		$sourcePrefix = $rootAutoload === [] ? '' : (new PluginManifestReader(new YamlReader()))->read($projectRoot . '/' . ArtifactFile::PLUGIN_MANIFEST)->description->getSrcNamespacePrefix();
		$sourcePrefix = trim($sourcePrefix, '\\');
		foreach ($rootAutoload as $kind => $mapping) {
			if (!is_array($mapping)) {
				throw new BuildException('Root Composer autoload mappings must name source directories under src/.');
			}
			foreach ($mapping as $namespace => $source) {
				if (!is_string($source)) {
					throw new BuildException('Root Composer autoload mappings must each use one source directory under src/. Multiple source roots are unsupported.');
				}
				$normalized = Path::normalizeRelative($source);
				if ($normalized !== ArtifactFile::SOURCE_DIRECTORY && !str_starts_with($normalized, ArtifactFile::SOURCE_DIRECTORY . '/')) {
					throw new BuildException("Root Composer autoload path {$source} is outside src/. Move plugin source under src/ and use the namespace layout declared by plugin.yml.");
				}
				if (!is_string($namespace) || ($namespace !== '' && preg_match('/^(?:[A-Za-z_][A-Za-z0-9_]*\\\\)+$/D', $namespace) !== 1)) {
					throw new BuildException('Root Composer mappings must use namespace prefixes ending in a backslash.');
				}
				$namespace = rtrim($namespace, '\\');
				if ($sourcePrefix !== '' && $namespace !== $sourcePrefix && !str_starts_with($namespace, $sourcePrefix . '\\')) {
					throw new BuildException("Root Composer namespace {$namespace} is outside plugin.yml src-namespace-prefix {$sourcePrefix} and would not autoload on Axolotl-PM.");
				}
				$suffix = $sourcePrefix === '' ? $namespace : ltrim(substr($namespace, strlen($sourcePrefix)), '\\');
				$expected = ArtifactFile::SOURCE_DIRECTORY . ($suffix === '' ? '' : '/' . str_replace('\\', '/', $suffix));
				$effective = $normalized . ($kind === 'psr-0' && $namespace !== '' ? '/' . str_replace('\\', '/', $namespace) : '');
				if ($effective !== $expected) {
					throw new BuildException("Root Composer namespace {$namespace} resolves to {$effective}, but Axolotl-PM expects {$expected} from plugin.yml. Align the mapping and source layout before building.");
				}
			}
		}
		$roots = $this->dependencyNames($composer['require'] ?? [], $path);
		if ($roots === [] && !$classmap) {
			return [];
		}
		$lockPath = $projectRoot . '/' . ArtifactFile::COMPOSER_LOCK;
		$lock = $this->readJson($lockPath);
		$content = array_intersect_key($composer, array_flip(['name', 'version', 'require', 'require-dev', 'conflict', 'replace', 'provide', 'minimum-stability', 'prefer-stable', 'repositories', 'extra']));
		$config = $composer['config'] ?? null;
		if (is_array($config)) {
			$relevantConfig = [];
			foreach (['platform', 'policy'] as $key) {
				if (isset($config[$key])) {
					$relevantConfig[$key] = $config[$key];
				}
			}
			if ($relevantConfig !== []) {
				$content['config'] = $relevantConfig;
			}
		}
		ksort($content);
		if (($lock['content-hash'] ?? null) !== hash(HashAlgorithm::MD5, json_encode($content, JSON_THROW_ON_ERROR))) {
			throw new BuildException('composer.lock is stale or lacks its Composer content-hash. Run composer update explicitly and review the lock change before preparation or building.');
		}
		$locked = [];
		$runtimePackages = $lock['packages'] ?? [];
		if (!is_array($runtimePackages)) {
			throw new BuildException("Invalid packages in {$lockPath}.");
		}
		foreach ($runtimePackages as $package) {
			$package = $this->object($package, $lockPath);
			if (!is_string($package['name'] ?? null)) {
				throw new BuildException("Invalid runtime package in {$lockPath}.");
			}
			$name = $package['name'];
			if (preg_match(self::PACKAGE_NAME_PATTERN, $name) !== 1) {
				throw new BuildException("Invalid locked package {$name}.");
			}
			if (isset($locked[$name])) {
				throw new BuildException("Duplicate locked package {$name}.");
			}
			$locked[$name] = $package;
		}
		$server = $locked['axolotl-pm/pocketmine-mp'] ?? [];
		$serverReplaces = $this->object($server['replace'] ?? [], 'Axolotl-PM replacements');
		$serverRequires = $this->object($server['require'] ?? [], 'Axolotl-PM requirements');
		$result = [];
		$pending = $roots;
		while ($pending !== []) {
			$name = array_shift($pending);
			if (!isset($locked[$name]) && isset($serverReplaces[$name])) {
				continue;
			}
			$requested = $name;
			$name = $this->implementation($name, $locked);
			if ($name === null) {
				throw new BuildException("Runtime dependency {$requested} is absent from composer.lock packages. Run Composer install or update explicitly. Development and virtual packages are not bundled.");
			}
			if (isset($result[$name])) {
				continue;
			}
			$package = $locked[$name];
			if (isset($serverRequires[$name]) || ($name === 'pocketmine/ext-encoding-polyfill' && isset($serverRequires['ext-encoding']))) {
				continue;
			}
			$extra = $package['extra'] ?? null;
			$virion = is_array($extra) ? ($extra['virion'] ?? null) : null;
			if ($virion !== null && (!is_array($virion) || !in_array($virion['spec'] ?? null, ['3.0', '3.1'], true))) {
				throw new BuildException("Composer runtime dependency {$name} has an unsupported extra.virion.spec.");
			}
			$this->antigen($package);
			if ($this->classmapRoots($package) === null) {
				$this->sourceDirectory($package);
			}
			$this->version($package);
			$result[$name] = $package;
			array_push($pending, ...$this->dependencyNames($package['require'] ?? [], $name));
		}
		ksort($result, SORT_STRING);
		return $result;
	}

	/** @param array<string, array<string, mixed>> $packages */
	public function implementation(string $name, array $packages) : ?string
	{
		if (isset($packages[$name])) {
			return $name;
		}
		$implementation = null;
		foreach ($packages as $candidate => $package) {
			$replace = $package['replace'] ?? [];
			if (!is_array($replace) || !is_string($replace[$name] ?? null)) {
				continue;
			}
			if ($implementation !== null) {
				throw new BuildException("Multiple locked packages replace {$name}. Resolve the ambiguity before building.");
			}
			$implementation = $candidate;
		}
		return $implementation;
	}

	/** @return list<VirionRequirement> */
	public function requirements(string $projectRoot) : array
	{
		$requirements = [];
		foreach ($this->packages($projectRoot) as $name => $package) {
			$requirements[] = new VirionRequirement(self::localName($name), $this->version($package), $projectRoot . '/' . ArtifactFile::COMPOSER_LOCK . ':' . $name, $this->fingerprint($package));
		}
		return $requirements;
	}

	public static function localName(string $name) : string
	{
		return str_replace('/', '.', $name);
	}

	public function sameMetadata(mixed $left, mixed $right) : bool
	{
		return $this->canonical($left) === $this->canonical($right);
	}

	/** @param array<string, mixed> $package */
	public function fingerprint(array $package) : string
	{
		$metadata = array_intersect_key($package, array_flip(['name', 'version', 'source', 'dist', 'autoload', 'require', 'replace', 'extra']));
		return hash(HashAlgorithm::SHA256, json_encode($this->canonical($metadata), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
	}

	private function canonical(mixed $value) : mixed
	{
		if (!is_array($value)) {
			return $value;
		}
		foreach ($value as $key => $entry) {
			$value[$key] = $this->canonical($entry);
		}
		if (!array_is_list($value)) {
			ksort($value);
		}
		return $value;
	}

	/** @param array<string, mixed> $package */
	public function version(array $package) : string
	{
		$version = $package['version'] ?? null;
		if (!is_string($version)) {
			throw new BuildException('Missing Composer package version.');
		}
		$semanticVersion = ltrim($version, 'v');
		if (VirionVersionConstraint::isValidVersion($semanticVersion)) {
			return $semanticVersion;
		}
		$name = is_string($package['name'] ?? null) ? $package['name'] : 'unknown';
		$source = $package['source'] ?? null;
		$reference = is_array($source) ? ($source['reference'] ?? null) : null;
		if (preg_match('~^dev-[A-Za-z0-9._/-]+$~D', $version) !== 1
			|| !is_array($source)
			|| ($source['type'] ?? null) !== 'git'
			|| !is_string($reference)
			|| strlen($reference) !== self::GIT_COMMIT_REFERENCE_LENGTH
			|| preg_match('/^[a-fA-F0-9]+$/D', $reference) !== 1) {
			throw new BuildException("Composer virion {$name} needs a semantic version or a development branch locked to a full Git commit in composer.lock.");
		}
		$dist = $package['dist'] ?? null;
		if (is_array($dist) && isset($dist['reference']) && $dist['reference'] !== $reference) {
			throw new BuildException("Composer virion {$name} has conflicting source and dist commit references in composer.lock.");
		}
		return '0.0.0-commit.' . strtolower($reference);
	}

	/** @param array<string, mixed> $package */
	public function antigen(array $package) : string
	{
		$extra = $this->object($package['extra'] ?? [], 'Composer package extra');
		if (array_key_exists('virion', $extra)) {
			$virion = $this->object($extra['virion'], 'Composer package extra.virion');
			$antigen = $virion['namespace-root'] ?? null;
		} else {
			$autoload = $this->object($package['autoload'] ?? [], 'Composer package autoload');
			$mapping = $this->object($autoload['psr-4'] ?? $autoload['psr-0'] ?? [], 'Composer namespace mapping');
			$antigen = rtrim(array_key_first($mapping) ?? '', '\\');
		}
		return $this->namespaceRoot($antigen);
	}

	private function namespaceRoot(mixed $value) : string
	{
		if (!is_string($value) || preg_match('/^(?:[A-Za-z_][A-Za-z0-9_]*\\\\)*[A-Za-z_][A-Za-z0-9_]*$/D', $value) !== 1) {
			throw new BuildException('Composer packages need a namespace-root or one named PSR-4 or PSR-0 namespace.');
		}
		return $value;
	}

	/** @param array<string, mixed> $package */
	public function sharedNamespace(array $package) : ?string
	{
		$extra = $this->object($package['extra'] ?? [], 'Composer package extra');
		$virion = $this->object($extra['virion'] ?? [], 'Composer package extra.virion');
		return isset($virion['shared-namespace-root']) ? $this->namespaceRoot($virion['shared-namespace-root']) : null;
	}

	/**
	 * @param array<string, mixed> $package
	 * @return list<string>|null
	 */
	public function classmapRoots(array $package) : ?array
	{
		$autoload = $this->object($package['autoload'] ?? [], 'Composer package autoload');
		$paths = $autoload['classmap'] ?? null;
		if ($this->sharedNamespace($package) === null && (!is_array($paths) || count($paths) <= 1)) {
			return null;
		}
		if (count($autoload) !== 1 || !is_array($paths) || !array_is_list($paths) || $paths === []) {
			throw new BuildException('A shared namespace requires explicit classmap directories.');
		}
		$roots = [];
		foreach ($paths as $path) {
			if (!is_string($path)) {
				throw new BuildException('Expected a Composer classmap directory.');
			}
			$roots[] = Path::normalizeRelative($path);
		}
		return $roots;
	}

	/** @param array<string, mixed> $package */
	public function excludesRootResources(array $package) : bool
	{
		$extra = $this->object($package['extra'] ?? [], 'Composer package extra');
		$virion = $this->object($extra['virion'] ?? [], 'Composer package extra.virion');
		$value = $virion['exclude-root-resources'] ?? false;
		if (!is_bool($value)) {
			$name = is_string($package['name'] ?? null) ? $package['name'] : 'unknown';
			throw new BuildException("Composer virion {$name} extra.virion.exclude-root-resources must be true or false.");
		}

		return $value;
	}

	/** @param array<string, mixed> $package */
	public function sourceDirectory(array $package) : string
	{
		$antigen = $this->antigen($package);
		$autoload = $package['autoload'] ?? null;
		if (!is_array($autoload) || count($autoload) !== 1) {
			throw new BuildException("Composer virion {$antigen} requires one PSR-4, namespace-based PSR-0, or classmap mapping. files and multiple roots are unsupported.");
		}
		$kind = array_key_first($autoload);
		$mapping = $autoload[$kind];
		if ($kind === 'classmap' && is_array($mapping) && array_keys($mapping) === [0] && is_string($mapping[0])) {
			$root = Path::normalizeRelativeDirectory($mapping[0]);
			$namespace = str_replace('\\', '/', $antigen);
			return $root === '' ? $namespace : $root . '/' . $namespace;
		}
		if (!in_array($kind, ['psr-4', 'psr-0'], true)) {
			throw new BuildException("Composer virion {$antigen} requires one PSR-4, namespace-based PSR-0, or classmap mapping. files and multiple roots are unsupported.");
		}
		if ($kind === 'psr-4' && is_array($mapping) && array_keys($mapping) === ['']) {
			$kind = 'psr-0';
			$mapping = [$antigen . '\\' => $mapping['']];
		}
		if (!is_array($mapping)
			|| array_keys($mapping) !== [$antigen . '\\']) {
			throw new BuildException("Composer virion {$antigen} requires one namespace mapping from {$antigen}\\ to one directory.");
		}
		$root = $mapping[$antigen . '\\'];
		if (is_array($root) && array_keys($root) === [0]) {
			$root = $root[0];
		}
		if (!is_string($root)) {
			throw new BuildException("Composer virion {$antigen} requires one source directory. Multiple autoload roots are unsupported.");
		}
		$root = Path::normalizeRelativeDirectory($root);
		if ($kind !== 'psr-0') {
			return $root;
		}
		$namespace = str_replace('\\', '/', $antigen);

		return $root === '' ? $namespace : $root . '/' . $namespace;
	}

	/** @return array<string, mixed> */
	public function object(mixed $value, string $path) : array
	{
		if (!is_array($value)) {
			throw new BuildException("Expected a JSON object in {$path}.");
		}
		$result = [];
		foreach ($value as $key => $entry) {
			if (!is_string($key)) {
				throw new BuildException("Expected named JSON object keys in {$path}.");
			}
			$result[$key] = $entry;
		}
		return $result;
	}

	/** @return list<string> */
	public function dependencyNames(mixed $requirements, string $source) : array
	{
		if (!is_array($requirements)) {
			throw new BuildException("Composer require in {$source} must be an object.");
		}
		$names = [];
		foreach ($requirements as $name => $constraint) {
			if (!is_string($name) || !is_string($constraint)) {
				throw new BuildException("Invalid Composer require entry in {$source}.");
			}
			if (preg_match('/^(php(?:-64bit|-ipv6|-zts|-debug)?|(?:ext|lib|composer)-[^\/]+)$/D', $name) === 1
				|| $name === 'axolotl-pm/pocketmine-mp') {
				continue;
			}
			if (preg_match(self::PACKAGE_NAME_PATTERN, $name) !== 1) {
				throw new BuildException("Invalid Composer package name {$name} in {$source}.");
			}
			$names[] = $name;
		}
		return $names;
	}

	/** @return array<string, mixed> */
	public function readJson(string $path) : array
	{
		if (!is_file($path) || Filesystem::isLink($path)) {
			throw new BuildException("Missing or unsafe {$path}. Run composer install --no-dev --no-scripts --no-plugins explicitly before prepare.");
		}
		$contents = file_get_contents($path);
		if ($contents === false) {
			throw new BuildException("Cannot read {$path}.");
		}
		try {
			$value = json_decode($contents, true, JsonLimits::MAX_NESTING_DEPTH, JSON_THROW_ON_ERROR);
		} catch (\JsonException $error) {
			throw new BuildException("Cannot parse {$path}: {$error->getMessage()}", 0, $error);
		}
		return $this->object($value, $path);
	}
}
