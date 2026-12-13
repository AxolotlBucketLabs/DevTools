<?php

declare(strict_types=1);

namespace AxolotlBucketLabs\DevTools\Build;

use AxolotlBucketLabs\DevTools\Support\ArtifactFile;
use AxolotlBucketLabs\DevTools\Support\Filesystem;
use AxolotlBucketLabs\DevTools\Support\Path;
use AxolotlBucketLabs\DevTools\Support\PhpSourceInspector;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use function basename;
use function count;
use function dirname;
use function file_exists;
use function file_put_contents;
use function is_dir;
use function str_ends_with;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use function var_export;

/**
 * Resolve declared classes without loading the project's Composer bootstrap.
 */
final class ComposerClassmap
{
	/** @param array<string, string> $classes */
	private function __construct(public readonly array $classes) {}

	public static function plugin(string $project) : ?self
	{
		if (!(new ComposerVirionPlan())->usesClassmap($project) || !is_dir($project . '/src')) {
			return null;
		}
		return self::scan($project, ['src']);
	}

	/** @param list<string> $roots */
	public static function scan(string $project, array $roots) : self
	{
		$inspector = new PhpSourceInspector();
		$filesystem = new Filesystem();
		$classes = [];
		$seen = [];
		foreach ($roots as $root) {
			$filesystem->assertNoSymbolicLinkComponents($project, $root);
			$directory = $project . '/' . $root;
			if (!is_dir($directory)) {
				throw new BuildException("Missing classmap directory {$directory}.");
			}
			$entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
			foreach ($entries as $entry) {
				if (!$entry instanceof SplFileInfo) {
					continue;
				}
				$path = $entry->getPathname();
				if (Filesystem::isLink($path)) {
					throw new BuildException("Refusing symbolic link in classmap at {$path}.");
				}
				if (!$entry->isFile() || !str_ends_with(strtolower($path), ArtifactFile::PHP_SOURCE_EXTENSION)) {
					continue;
				}
				$relative = Path::normalizeRelative(substr($path, strlen($project) + 1));
				if (Path::isSensitive($relative) || Path::isHiddenOrTemporary($relative)) {
					throw new BuildException("Refusing hidden or sensitive classmap source {$relative}.");
				}
				$symbols = $inspector->inspect($path);
				if ($symbols->classes === [] || count($symbols->namespaces) > 1) {
					throw new BuildException("Classmap source {$path} must declare classes in one namespace.");
				}
				foreach ($symbols->classes as $class) {
					$key = strtolower($class);
					if (isset($seen[$key])) {
						throw new BuildException("Duplicate classmap declaration {$class} in {$path} and {$seen[$key]}.");
					}
					$seen[$key] = $classes[$class] = $path;
				}
			}
		}
		return new self($classes);
	}

	/** Copy each source once. Colocated types load the primary file with require_once. */
	public function stage(Filesystem $filesystem, string $target, string $prefix, ?string $shared = null, ?string $main = null) : void
	{
		$origins = [];
		$prefix = $prefix === '' ? '' : $prefix . '\\';
		$classes = $main !== null && isset($this->classes[$main]) ? [$main => $this->classes[$main]] + $this->classes : $this->classes;
		foreach ($classes as $class => $file) {
			$directory = $target;
			if ($shared !== null && str_starts_with($class, $shared . '\\')) {
				$directory = dirname($target) . '/shared';
				$relative = substr($class, strlen($shared) + 1);
			} elseif (str_starts_with($class, $prefix)) {
				$relative = substr($class, strlen($prefix));
			} else {
				throw new BuildException("The classmap PHP source is outside {$prefix} in {$file} ({$class}).");
			}
			$path = $directory . '/' . Path::normalizeRelative(str_replace('\\', '/', $relative) . '.php');
			if (file_exists($path)) {
				throw new BuildException("Classmap output collides at {$path}.");
			}
			if (!isset($origins[$file])) {
				$filesystem->copyFile($file, $path);
				$origins[$file] = $path;
			} else {
				$origin = var_export(basename($origins[$file]), true);
				if (dirname($origins[$file]) !== dirname($path) || file_put_contents($path, "<?php\n\ndeclare(strict_types=1);\n\nrequire_once __DIR__ . '/' . {$origin};\n") === false) {
					throw new BuildException("Cannot create classmap loader for {$class}.");
				}
			}
		}
	}
}
