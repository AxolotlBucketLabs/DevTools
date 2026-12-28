import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { buildMatrix } from './build-ecosystem-matrix.mjs';

const root = new URL('../../', import.meta.url);
const inventory = JSON.parse(readFileSync(new URL('docs/ecosystem.json', root), 'utf8'));
const compatibility = JSON.parse(readFileSync(new URL('docs/ecosystem-compatibility.json', root), 'utf8'));

test('ecosystem compatibility profiles produce one build for every declared role', () => {
	const matrix = buildMatrix(inventory, compatibility);
	const expectedRoleCount = compatibility.projects.reduce((count, project) => count + project.roles.length, 0);

	assert.equal(matrix.length, expectedRoleCount);
	assert.equal(compatibility.projects.length, inventory.summary.total_repositories);
	assert.equal(new Set(matrix.map(({ repository }) => repository)).size, inventory.summary.total_repositories);
	assert.ok(matrix.some(({ repository, type, submodules }) => repository === 'NhanAZ-Plugins/AdvancedRules' && type === 'plugin' && submodules === 'true'));
	assert.ok(matrix.some(({ repository, type, submodules }) => repository === 'NhanAZ-Plugins/Calculator' && type === 'plugin' && submodules === 'true'));
	assert.ok(matrix.some(({ repository, type, submodules }) => repository === 'AxolotlBucketLabs/EasyEdit' && type === 'plugin' && submodules === 'true'));
	assert.ok(matrix.some(({ repository, type }) => repository === 'AxolotlBucketLabs/CustomAlerts' && type === 'plugin'));
	assert.ok(matrix.some(({ repository, type }) => repository === 'AxolotlBucketLabs/GHRP' && type === 'plugin'));
	assert.ok(matrix.some(({ repository, prepare_dependencies, prepare_script }) =>
		repository === 'NhanAZ-Plugins/MagicCrates' && prepare_dependencies === 'true'
		&& prepare_script === 'tools/prepare-axolotl-compat.php'));
	assert.ok(matrix.some(({ repository, prepare_dependencies }) =>
		repository === 'nicholass003/LittleBrother' && prepare_dependencies === 'true'));
	for (const repository of ['NhanAZ-Plugins/CustomJoinSound', 'NhanAZ-Plugins/VisibleBorder', 'NhanAZ-Plugins/NetherReactor', 'NhanAZ-Plugins/PrismGhostBlock']) {
		assert.ok(matrix.some(({ repository: candidate, type, dependencies }) => candidate === repository && type === 'plugin' && dependencies.some(({ name }) => name === 'ResourcePackManager')));
	}
});

test('ecosystem compatibility profiles reject unpinned or unsafe dependency inputs', () => {
	const invalidProfiles = [
		{ dependencies: [{ type: 'git', name: 'Lib', repository: 'owner/repo', ref: 'main' }] },
		{ virions_path: '../virions' },
		{ virions_path: 'C:\\outside\\virions' },
		{ dependencies: [{ type: 'phar', name: 'Lib', url: 'http://github.com/owner/repo/releases/download/v1/Lib.phar', filename: 'Lib.phar', sha256: 'a'.repeat(64) }] },
	];

	for (const invalidProfile of invalidProfiles) {
		const invalidCompatibility = structuredClone(compatibility);
		invalidCompatibility.projects[0] = { ...invalidCompatibility.projects[0], ...invalidProfile };
		assert.throws(() => buildMatrix(inventory, invalidCompatibility));
	}
});
