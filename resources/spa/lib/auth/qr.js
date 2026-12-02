/**
 * Minimal QR code encoder (byte mode, error correction M, versions 1–20), drawn in the browser so
 * the authenticator secret never goes to a third-party QR service. Follows ISO/IEC 18004 the same
 * way Project Nayuki's reference encoder does. qrMatrix(text) → boolean[][] (true = dark).
 */

// Per version (index 0 = v1), ECC level M: [ec codewords per block, number of blocks]
const ECC_M = [
    [10, 1], [16, 1], [26, 1], [18, 2], [24, 2], [16, 4], [18, 4], [22, 4], [22, 5], [26, 5],
    [30, 5], [22, 8], [22, 9], [24, 9], [24, 10], [28, 10], [28, 11], [26, 13], [26, 14], [26, 16],
];

function rawModules(ver) {
    let r = (16 * ver + 128) * ver + 64;
    if (ver >= 2) {
        const n = Math.floor(ver / 7) + 2;
        r -= (25 * n - 10) * n - 55;
        if (ver >= 7) r -= 36;
    }
    return r;
}
const dataCodewords = (ver) => Math.floor(rawModules(ver) / 8) - ECC_M[ver - 1][0] * ECC_M[ver - 1][1];

// GF(256) Reed–Solomon
function rsMul(x, y) {
    let z = 0;
    for (let i = 7; i >= 0; i--) {
        z = (z << 1) ^ ((z >>> 7) * 0x11d);
        z ^= ((y >>> i) & 1) * x;
    }
    return z;
}
function rsDivisor(degree) {
    const r = new Array(degree).fill(0);
    r[degree - 1] = 1;
    let root = 1;
    for (let i = 0; i < degree; i++) {
        for (let j = 0; j < r.length; j++) {
            r[j] = rsMul(r[j], root);
            if (j + 1 < r.length) r[j] ^= r[j + 1];
        }
        root = rsMul(root, 0x02);
    }
    return r;
}
function rsRemainder(data, div) {
    const r = div.map(() => 0);
    for (const b of data) {
        const f = b ^ r.shift();
        r.push(0);
        div.forEach((c, i) => (r[i] ^= rsMul(c, f)));
    }
    return r;
}

function alignPositions(ver) {
    if (ver === 1) return [];
    const n = Math.floor(ver / 7) + 2;
    const step = ver === 32 ? 26 : Math.ceil((ver * 4 + 4) / (n * 2 - 2)) * 2;
    const out = [6];
    for (let pos = ver * 4 + 10; out.length < n; pos -= step) out.splice(1, 0, pos);
    return out;
}

export function qrMatrix(text, forceMask = -1) {
    const bytes = Array.from(new TextEncoder().encode(text));
    let ver = 1;
    for (; ver <= 20; ver++) {
        const cc = ver < 10 ? 8 : 16;
        if (4 + cc + bytes.length * 8 <= dataCodewords(ver) * 8) break;
    }
    if (ver > 20) throw new Error('Text too long for QR');

    // Bit stream
    const bits = [];
    const put = (val, len) => {
        for (let i = len - 1; i >= 0; i--) bits.push((val >>> i) & 1);
    };
    put(0b0100, 4);
    put(bytes.length, ver < 10 ? 8 : 16);
    bytes.forEach((b) => put(b, 8));
    const cap = dataCodewords(ver) * 8;
    put(0, Math.min(4, cap - bits.length));
    put(0, (8 - (bits.length % 8)) % 8);
    for (let pad = 0xec; bits.length < cap; pad ^= 0xec ^ 0x11) put(pad, 8);
    const data = [];
    for (let i = 0; i < bits.length; i += 8) data.push(parseInt(bits.slice(i, i + 8).join(''), 2));

    // Blocks + ECC, interleaved
    const [ecLen, numBlocks] = ECC_M[ver - 1];
    const raw = Math.floor(rawModules(ver) / 8);
    const numShort = numBlocks - (raw % numBlocks);
    const shortLen = Math.floor(raw / numBlocks);
    const div = rsDivisor(ecLen);
    const blocks = [];
    for (let i = 0, k = 0; i < numBlocks; i++) {
        const dat = data.slice(k, k + shortLen - ecLen + (i < numShort ? 0 : 1));
        k += dat.length;
        const ecc = rsRemainder(dat, div);
        if (i < numShort) dat.push(0);
        blocks.push(dat.concat(ecc));
    }
    const codewords = [];
    for (let i = 0; i < blocks[0].length; i++) {
        blocks.forEach((b, j) => {
            if (i !== shortLen - ecLen || j >= numShort) codewords.push(b[i]);
        });
    }

    // Matrix
    const size = ver * 4 + 17;
    const m = Array.from({ length: size }, () => new Array(size).fill(false));
    const fn = Array.from({ length: size }, () => new Array(size).fill(false));
    const set = (x, y, dark) => {
        m[y][x] = dark;
        fn[y][x] = true;
    };
    for (let i = 0; i < size; i++) {
        set(6, i, i % 2 === 0);
        set(i, 6, i % 2 === 0);
    }
    const finder = (cx, cy) => {
        for (let dy = -4; dy <= 4; dy++)
            for (let dx = -4; dx <= 4; dx++) {
                const d = Math.max(Math.abs(dx), Math.abs(dy));
                const x = cx + dx;
                const y = cy + dy;
                if (x >= 0 && x < size && y >= 0 && y < size) set(x, y, d !== 2 && d !== 4);
            }
    };
    finder(3, 3);
    finder(size - 4, 3);
    finder(3, size - 4);
    const al = alignPositions(ver);
    al.forEach((ax, i) =>
        al.forEach((ay, j) => {
            if ((i === 0 && j === 0) || (i === 0 && j === al.length - 1) || (i === al.length - 1 && j === 0)) return;
            for (let dy = -2; dy <= 2; dy++) for (let dx = -2; dx <= 2; dx++) set(ax + dx, ay + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1);
        }),
    );
    const drawFormat = (mask) => {
        const dataBits = (0 << 3) | mask; // ECC M = 0b00
        let rem = dataBits;
        for (let i = 0; i < 10; i++) rem = (rem << 1) ^ ((rem >>> 9) * 0x537);
        const b = ((dataBits << 10) | rem) ^ 0x5412;
        const bit = (i) => ((b >>> i) & 1) !== 0;
        for (let i = 0; i <= 5; i++) set(8, i, bit(i));
        set(8, 7, bit(6));
        set(8, 8, bit(7));
        set(7, 8, bit(8));
        for (let i = 9; i < 15; i++) set(14 - i, 8, bit(i));
        for (let i = 0; i < 8; i++) set(size - 1 - i, 8, bit(i));
        for (let i = 8; i < 15; i++) set(8, size - 15 + i, bit(i));
        set(8, size - 8, true);
    };
    drawFormat(0);
    if (ver >= 7) {
        let rem = ver;
        for (let i = 0; i < 12; i++) rem = (rem << 1) ^ ((rem >>> 11) * 0x1f25);
        const b = (ver << 12) | rem;
        for (let i = 0; i < 18; i++) {
            const dark = ((b >>> i) & 1) !== 0;
            const a = size - 11 + (i % 3);
            const c = Math.floor(i / 3);
            set(a, c, dark);
            set(c, a, dark);
        }
    }

    // Data (zigzag)
    let idx = 0;
    for (let right = size - 1; right >= 1; right -= 2) {
        if (right === 6) right = 5;
        for (let vert = 0; vert < size; vert++)
            for (let j = 0; j < 2; j++) {
                const x = right - j;
                const upward = ((right + 1) & 2) === 0;
                const y = upward ? size - 1 - vert : vert;
                if (!fn[y][x] && idx < codewords.length * 8) {
                    m[y][x] = ((codewords[idx >>> 3] >>> (7 - (idx & 7))) & 1) !== 0;
                    idx++;
                }
            }
    }

    const MASKS = [
        (x, y) => (x + y) % 2 === 0,
        (x, y) => y % 2 === 0,
        (x) => x % 3 === 0,
        (x, y) => (x + y) % 3 === 0,
        (x, y) => (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0,
        (x, y) => ((x * y) % 2) + ((x * y) % 3) === 0,
        (x, y) => (((x * y) % 2) + ((x * y) % 3)) % 2 === 0,
        (x, y) => (((x + y) % 2) + ((x * y) % 3)) % 2 === 0,
    ];
    const applyMask = (k) => {
        for (let y = 0; y < size; y++) for (let x = 0; x < size; x++) if (!fn[y][x] && MASKS[k](x, y)) m[y][x] = !m[y][x];
    };
    const penalty = () => {
        let p = 0;
        const runs = (get) => {
            for (let a = 0; a < size; a++) {
                let run = 1;
                for (let b = 1; b <= size; b++) {
                    if (b < size && get(a, b) === get(a, b - 1)) run++;
                    else {
                        if (run >= 5) p += run - 2;
                        run = 1;
                    }
                }
                for (let b = 0; b + 10 < size + 1; b++) {
                    const seq = [];
                    for (let k = 0; k < 11 && b + k < size; k++) seq.push(get(a, b + k) ? 1 : 0);
                    const s = seq.join('');
                    if (s === '10111010000' || s === '00001011101') p += 40;
                }
            }
        };
        runs((a, b) => m[a][b]);
        runs((a, b) => m[b][a]);
        let dark = 0;
        for (let y = 0; y < size; y++)
            for (let x = 0; x < size; x++) {
                if (m[y][x]) dark++;
                if (x < size - 1 && y < size - 1 && m[y][x] === m[y][x + 1] && m[y][x] === m[y + 1][x] && m[y][x] === m[y + 1][x + 1]) p += 3;
            }
        const total = size * size;
        p += (Math.ceil(Math.abs(dark * 20 - total * 10) / total) - 1) * 10;
        return p;
    };
    let best = 0;
    let bestP = Infinity;
    for (let k = 0; k < 8; k++) {
        applyMask(k);
        drawFormat(k);
        const p = penalty();
        if (p < bestP) {
            bestP = p;
            best = k;
        }
        applyMask(k);
    }
    if (forceMask >= 0) best = forceMask;
    applyMask(best);
    drawFormat(best);
    return m;
}

/** SVG path data for the dark modules, with a quiet zone of `margin` modules. */
export function qrPath(text, margin = 1) {
    const m = qrMatrix(text);
    let d = '';
    m.forEach((row, y) => row.forEach((dark, x) => dark && (d += `M${x + margin} ${y + margin}h1v1h-1z`)));
    return { d, size: m.length + margin * 2 };
}
