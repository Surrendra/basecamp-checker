import test from 'node:test';
import assert from 'node:assert/strict';
import {
  resolvePublicLabel,
  isBaseDomainHost,
  buildBasecampUrl,
  buildBaseDomainUrl,
  displayBasecampHost,
} from '../src/lib/hostname.ts';

test('valid hostnames preserve tenant context and normalize case, port and final dot', () => {
  for (const host of ['BATUR.basecamp.test:3000', 'batur.basecamp.test.', 'batur.basecamp.test']) {
    assert.equal(resolvePublicLabel(host, 'basecamp.test'), 'batur');
  }
  assert.equal(resolvePublicLabel('batur.localhost:3000', 'basecamp.test', 'localhost'), 'batur');
});

test('unrelated, nested, reserved and malformed hosts do not resolve', () => {
  for (const host of [
    'basecamp.test',
    'admin.basecamp.test',
    'api.basecamp.test',
    'www.basecamp.test',
    'mail.basecamp.test',
    'static.basecamp.test',
    'batur.basecamp.test.evil.test',
    'x.batur.basecamp.test',
    'batur..basecamp.test',
    'batur.basecamp.test..',
    '-batur.basecamp.test',
    'https://batur.basecamp.test',
    'batur.basecamp.test:0',
    'batur.basecamp.test:65536',
    'batur.basecamp.test/path',
    'batur.basecamp.test@evil.test',
    'batur.localhost',
  ]) {
    assert.equal(resolvePublicLabel(host, 'basecamp.test'), null, host);
  }
});

test('base domain detection accepts root, www, and local aliases when configured', () => {
  for (const host of ['basecamp.test', 'BASECAMP.TEST:3000', 'basecamp.test.', 'www.basecamp.test', 'www.basecamp.test:3000']) {
    assert.equal(isBaseDomainHost(host, 'basecamp.test'), true, host);
  }
  assert.equal(isBaseDomainHost('localhost:3000', 'basecamp.test', 'localhost'), true);
  assert.equal(isBaseDomainHost('127.0.0.1:3000', 'basecamp.test', 'localhost'), true);
  assert.equal(isBaseDomainHost('localhost:3000', 'basecamp.test'), false);
  assert.equal(isBaseDomainHost('127.0.0.1:3000', 'basecamp.test'), false);

  for (const host of [
    'batur.basecamp.test',
    'admin.basecamp.test',
    'api.basecamp.test',
    'www.www.basecamp.test',
    'basecamp.test.evil.test',
    'basecamp.test:0',
    'basecamp.test:70000',
    'https://basecamp.test',
  ]) {
    assert.equal(isBaseDomainHost(host, 'basecamp.test', 'localhost'), false, host);
  }
});

test('basecamp subdomain links preserve local or production domain and port', () => {
  assert.equal(
    buildBasecampUrl('batur-toya-bungkah', 'localhost:3000', 'basecamp.test', 'localhost', '/?lang=id'),
    '//batur-toya-bungkah.localhost:3000/?lang=id',
  );
  assert.equal(
    buildBasecampUrl('batur-toya-bungkah', '127.0.0.1:3000', 'basecamp.test', 'localhost', '/jalur/1?lang=en'),
    '//batur-toya-bungkah.localhost:3000/jalur/1?lang=en',
  );
  assert.equal(
    buildBasecampUrl('agung-pengubengan', 'www.basecamp.test', 'basecamp.test', '', '/?lang=id'),
    '//agung-pengubengan.basecamp.test/?lang=id',
  );
  assert.equal(
    displayBasecampHost('agung-pengubengan', 'basecamp.test:8443', 'basecamp.test', ''),
    'agung-pengubengan.basecamp.test:8443',
  );
  assert.equal(
    buildBaseDomainUrl('batur-toya-bungkah.localhost:3000', 'akumendaki.xyz', 'localhost', '/?lang=id'),
    '//localhost:3000/?lang=id',
  );
  assert.equal(
    buildBaseDomainUrl('batur-toya-bungkah.akumendaki.xyz', 'akumendaki.xyz', '', '/?lang=en'),
    '//akumendaki.xyz/?lang=en',
  );
});
