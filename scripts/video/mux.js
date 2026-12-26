// abdullah fayyaz
// Minimal MP4 (ISO BMFF) muxer for one H.264 track, constant frame rate, no B-frames, no audio.
// Input: avcC decoder description, array of {data: Buffer, key: boolean}. Output: Buffer with "moov" before "mdat" (fast start).
'use strict';

const u32 = (n) => { const b = Buffer.alloc(4); b.writeUInt32BE(n >>> 0); return b; };
const u16 = (n) => { const b = Buffer.alloc(2); b.writeUInt16BE(n & 0xffff); return b; };
const box = (type, ...parts) => {
  const body = Buffer.concat(parts);
  return Buffer.concat([u32(body.length + 8), Buffer.from(type, 'latin1'), body]);
};
const full = (type, version, flags, ...parts) => box(type, Buffer.from([version, (flags >> 16) & 255, (flags >> 8) & 255, flags & 255]), ...parts);
const MATRIX = Buffer.concat([0x00010000, 0, 0, 0, 0x00010000, 0, 0, 0, 0x40000000].map(u32));

function mux({ width, height, fps, avcC, samples }) {
  const n = samples.length;
  const ftyp = box('ftyp', Buffer.from('isom', 'latin1'), u32(0x200), Buffer.from('isomiso2avc1mp41', 'latin1'));
  const buildMoov = (chunkOffset) => {
    const stsd = full('stsd', 0, 0, u32(1), box('avc1',
      Buffer.alloc(6), u16(1), u16(0), u16(0), Buffer.alloc(12), u16(width), u16(height),
      u32(0x00480000), u32(0x00480000), u32(0), u16(1), Buffer.alloc(32), u16(0x18), u16(0xffff), box('avcC', avcC)));
    const keys = []; samples.forEach((s, i) => { if (s.key) keys.push(i + 1); });
    const stbl = box('stbl', stsd,
      full('stts', 0, 0, u32(1), u32(n), u32(1)),
      full('stss', 0, 0, u32(keys.length), ...keys.map(u32)),
      full('stsc', 0, 0, u32(1), u32(1), u32(n), u32(1)),
      full('stsz', 0, 0, u32(0), u32(n), ...samples.map((s) => u32(s.data.length))),
      full('stco', 0, 0, u32(1), u32(chunkOffset)));
    const minf = box('minf', full('vmhd', 0, 1, u16(0), u16(0), u16(0), u16(0)),
      box('dinf', full('dref', 0, 0, u32(1), full('url ', 0, 1))), stbl);
    const mdia = box('mdia', full('mdhd', 0, 0, u32(0), u32(0), u32(fps), u32(n), u16(0x55c4), u16(0)),
      full('hdlr', 0, 0, u32(0), Buffer.from('vide', 'latin1'), u32(0), u32(0), u32(0), Buffer.from('VideoHandler\0', 'latin1')), minf);
    const trak = box('trak', full('tkhd', 0, 3, u32(0), u32(0), u32(1), u32(0), u32(n), u32(0), u32(0), u16(0), u16(0), u16(0), u16(0),
      MATRIX, u32(width << 16), u32(height << 16)), mdia);
    return box('moov', full('mvhd', 0, 0, u32(0), u32(0), u32(fps), u32(n), u32(0x00010000), u16(0x0100), u16(0), u32(0), u32(0),
      MATRIX, Buffer.alloc(24), u32(2)), trak);
  };
  const probe = buildMoov(0);
  const moov = buildMoov(ftyp.length + probe.length + 8);
  const data = Buffer.concat(samples.map((s) => s.data));
  const mdatHead = Buffer.concat([u32(data.length + 8), Buffer.from('mdat', 'latin1')]);
  return Buffer.concat([ftyp, moov, mdatHead, data]);
}

module.exports = { mux };
