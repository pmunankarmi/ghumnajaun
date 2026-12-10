/* Release safety: stale checkouts and omitted theme changes cannot publish. */
const fs = require('fs');
const os = require('os');
const path = require('path');
const {execFileSync, spawnSync} = require('child_process');
const assert = require('assert/strict');
const guard = path.resolve(__dirname, '../check-publish-state.sh');
const fixture = fs.mkdtempSync(path.join(os.tmpdir(), 'gj-publish-guard-'));
function git(...args) { return execFileSync('git', args, {cwd:fixture, encoding:'utf8', stdio:['ignore','pipe','pipe']}).trim(); }
function commit(message) { git('-c','user.name=Release test','-c','user.email=release-test@example.invalid','commit','-qm',message); }
function check(expected, reason) {
 const result = spawnSync('bash',[guard,'refs/remotes/origin/main'],{cwd:fixture,encoding:'utf8'});
 assert.equal(result.status, expected, result.stdout + result.stderr);
 if (reason) assert.ok(result.stderr.includes(reason), result.stderr);
}
try {
 git('init','-q');
 fs.mkdirSync(path.join(fixture,'wordpress/ghumnajaun'), {recursive:true});
 const theme = path.join(fixture,'wordpress/ghumnajaun/front-page.php');
 fs.writeFileSync(theme,'<?php // current theme\n');
 git('add','.'); commit('Current published theme');
 const baseline = git('rev-parse','HEAD');
 git('update-ref','refs/remotes/origin/main',baseline);
 check(0);
 fs.writeFileSync(theme,'<?php // newer local changes\n'); check(1,'uncommitted');
 assert.ok(fs.readFileSync(theme,'utf8').includes('newer local changes')); // Guard must preserve work.
 git('add','.'); check(1,'staged'); commit('Reviewed improvement'); check(0);
 const untracked = path.join(fixture,'wordpress/ghumnajaun/faq.php');
 fs.writeFileSync(untracked,'<?php // unpublished section\n'); check(1,'untracked');
 git('add','.'); commit('Add section'); check(0);
 fs.writeFileSync(path.join(fixture,'editorial-note.txt'),'Unrelated user work'); check(0);
 const future = execFileSync('git',['-c','user.name=Release test','-c','user.email=release-test@example.invalid','commit-tree',git('rev-parse','HEAD^{tree}'),'-p',baseline],{cwd:fixture,input:'Remote advanced independently\n',encoding:'utf8'}).trim();
 git('update-ref','refs/remotes/origin/main',future); check(1,'stale or diverged');
 console.log('PASS clean current commits, dirty/staged/untracked source rejection, work preservation and stale-main rejection');
} finally { fs.rmSync(fixture,{recursive:true,force:true}); }
