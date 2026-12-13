import assert from 'node:assert/strict';
import test from 'node:test';
import { haversineKm } from '../../resources/js/haversine.js';

test('Haversine returns zero for identical coordinates', () => {
    assert.equal(haversineKm(0.5071, 101.4478, 0.5071, 101.4478), 0);
});

test('Haversine handles short distances across the antimeridian', () => {
    const distance = haversineKm(0, 179.5, 0, -179.5);

    assert.ok(Math.abs(distance - 111.2) < 0.2);
});

test('Haversine returns the expected distance for one degree of latitude', () => {
    const distance = haversineKm(0, 0, 1, 0);

    assert.ok(Math.abs(distance - 111.2) < 0.2);
});
