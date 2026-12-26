// abdullah fayyaz
// Runs in a second tab. Receives JPEG frames, encodes H.264 with WebCodecs at one or more sizes, hands the bytes back.
(function () {
  'use strict';
  var E = { outs: [], fps: 30, count: 0, err: null, keyNext: true };

  E.init = function (outs, fps) {
    E.fps = fps;
    E.outs = outs.map(function (o) {
      var out = { name: o.name, width: o.width, height: o.height, chunks: [], desc: null, lastTs: -1, monotonic: true };
      out.enc = new VideoEncoder({
        output: function (chunk, meta) {
          if (meta && meta.decoderConfig && meta.decoderConfig.description && !out.desc) { out.desc = new Uint8Array(meta.decoderConfig.description); }
          var d = new Uint8Array(chunk.byteLength); chunk.copyTo(d);
          if (chunk.timestamp <= out.lastTs) { out.monotonic = false; }
          out.lastTs = chunk.timestamp;
          out.chunks.push({ d: d, key: chunk.type === 'key' });
        },
        error: function (e) { E.err = String(e); }
      });
      out.enc.configure({ codec: 'avc1.640028', width: o.width, height: o.height, bitrate: o.bitrate, framerate: fps, avc: { format: 'avc' }, latencyMode: 'quality', bitrateMode: 'variable' });
      if (o.scaled) { out.canvas = new OffscreenCanvas(o.width, o.height); out.ctx = out.canvas.getContext('2d'); }
      return out;
    });
    return true;
  };

  E.add = async function (b64) {
    if (E.err) { throw new Error(E.err); }
    var blob = await (await fetch('data:image/jpeg;base64,' + b64)).blob();
    var bmp = await createImageBitmap(blob);
    var ts = Math.round(E.count * 1e6 / E.fps);
    var key = E.count % 60 === 0 || E.keyNext;
    E.keyNext = false;
    for (var i = 0; i < E.outs.length; i++) {
      var o = E.outs[i], vf;
      if (o.scaled) { o.ctx.imageSmoothingQuality = 'high'; o.ctx.drawImage(bmp, 0, 0, o.width, o.height); vf = new VideoFrame(o.canvas, { timestamp: ts, duration: Math.round(1e6 / E.fps) }); }
      else { vf = new VideoFrame(bmp, { timestamp: ts, duration: Math.round(1e6 / E.fps) }); }
      o.enc.encode(vf, { keyFrame: key });
      vf.close();
    }
    bmp.close();
    E.count++;
    while (E.outs[0].enc.encodeQueueSize > 6) { await new Promise(function (r) { setTimeout(r, 4); }); }
    return E.count;
  };

  /** Flush the encoders and hand back everything encoded so far (one scene). The next frame starts with a key frame. */
  E.drain = async function () {
    var res = [];
    for (var i = 0; i < E.outs.length; i++) {
      var o = E.outs[i];
      await o.enc.flush();
      var total = o.chunks.reduce(function (a, c) { return a + c.d.length; }, 0);
      o.last = new Uint8Array(total);
      var off = 0;
      o.chunks.forEach(function (c) { o.last.set(c.d, off); off += c.d.length; });
      res.push({ name: o.name, width: o.width, height: o.height, n: o.chunks.length, total: total, monotonic: o.monotonic,
        sizes: o.chunks.map(function (c) { return c.d.length; }), keys: o.chunks.map(function (c) { return c.key ? 1 : 0; }),
        avcC: Array.prototype.slice.call(o.desc || []) });
      o.chunks = [];
    }
    E.keyNext = true;
    return res;
  };

  E.slice = function (i, off, len) {
    var u8 = E.outs[i].last.subarray(off, off + len);
    return new Promise(function (res) {
      var fr = new FileReader();
      fr.onload = function () { res(String(fr.result).split(',')[1]); };
      fr.readAsDataURL(new Blob([u8]));
    });
  };

  window.ENC = E;
})();
