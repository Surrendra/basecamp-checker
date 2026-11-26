import test from 'node:test';
import assert from 'node:assert/strict';
import { resolvePublicLabel } from '../src/lib/hostname.ts';
test('valid hostnames preserve tenant context and normalize case, port and final dot', () => {
  for (const host of ['BATUR.basecamp.test:3000','batur.basecamp.test.','batur.basecamp.test']) assert.equal(resolvePublicLabel(host,'basecamp.test'),'batur');
  assert.equal(resolvePublicLabel('batur.localhost:3000','basecamp.test','localhost'),'batur');
});
test('unrelated, nested, reserved and malformed hosts do not resolve', () => {
  for(const host of ['basecamp.test','admin.basecamp.test','api.basecamp.test','www.basecamp.test','mail.basecamp.test','static.basecamp.test','batur.basecamp.test.evil.test','x.batur.basecamp.test','batur..basecamp.test','batur.basecamp.test..','-batur.basecamp.test','https://batur.basecamp.test','batur.basecamp.test:0','batur.basecamp.test:65536','batur.basecamp.test/path','batur.basecamp.test@evil.test','batur.localhost']) assert.equal(resolvePublicLabel(host,'basecamp.test'),null,host);
});
