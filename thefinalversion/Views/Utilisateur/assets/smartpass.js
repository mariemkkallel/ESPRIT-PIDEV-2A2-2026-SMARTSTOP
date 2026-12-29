(function () {
  function textOf(root, selector) {
    var el = root.querySelector(selector);
    return el ? el.textContent.replace(/\s+/g, ' ').trim() : '';
  }

  function ascii(value) {
    return String(value || '')
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/[^\x20-\x7E]/g, '');
  }

  function pdfEscape(value) {
    return ascii(value).replace(/\\/g, '\\\\').replace(/\(/g, '\\(').replace(/\)/g, '\\)');
  }

  function makePdfBytes(card) {
    var canvas = card.querySelector('.smartpass-qr canvas');
    var jpeg = null;
    if (canvas) {
      try {
        var dataUrl = canvas.toDataURL('image/jpeg', 0.92);
        var base64 = dataUrl.split(',')[1];
        var raw = atob(base64);
        jpeg = new Uint8Array(raw.length);
        for (var i = 0; i < raw.length; i++) jpeg[i] = raw.charCodeAt(i);
      } catch (e) { jpeg = null; }
    }

    var dates = card.querySelectorAll('.smartpass-validity strong');
    var title = textOf(card, '.smartpass-details h3') || 'Abonnement SmartStop';
    var holder = textOf(card, '.smartpass-holder');
    var start = dates[0] ? dates[0].textContent.trim() : '-';
    var end = dates[1] ? dates[1].textContent.trim() : '-';
    var status = textOf(card, '.smartpass-status strong') || 'Non disponible';
    var points = textOf(card, '.smartpass-points strong') || '0 pts';
    var reference = textOf(card, '.smartpass-bottom span:last-child').replace(/^REFERENCE\s*/i, '') || '-';

    var commands = [
      'q 0.92 0.97 0.97 rg 0 0 595 420 re f Q',
      'q 1 1 1 rg 28 28 539 364 re f Q',
      'q 0.03 0.46 0.52 rg 48 350 499 2 re f Q',
      'BT /F1 22 Tf 0.03 0.46 0.52 rg 48 365 Td (SMARTSTOP) Tj ET',
      'BT /F1 13 Tf 0.03 0.46 0.52 rg 450 367 Td (SMARTPASS+) Tj ET',
      'BT /F1 9 Tf 0.10 0.22 0.28 rg 48 320 Td (CARTE D ABONNEMENT NUMERIQUE) Tj ET',
      'BT /F1 20 Tf 0.10 0.22 0.28 rg 48 285 Td (' + pdfEscape(title) + ') Tj ET',
      'BT /F1 12 Tf 0.10 0.22 0.28 rg 48 260 Td (' + pdfEscape(holder) + ') Tj ET',
      'BT /F1 9 Tf 0.35 0.42 0.45 rg 48 220 Td (VALIDE DU) Tj 165 0 Td (JUSQU AU) Tj ET',
      'BT /F1 13 Tf 0.10 0.22 0.28 rg 48 198 Td (' + pdfEscape(start) + ') Tj 165 0 Td (' + pdfEscape(end) + ') Tj ET',
      'BT /F1 9 Tf 0.35 0.42 0.45 rg 48 150 Td (STATUT) Tj 165 0 Td (POINTS FIDELITE) Tj ET',
      'BT /F1 13 Tf 0.03 0.46 0.52 rg 48 128 Td (' + pdfEscape(status) + ') Tj 165 0 Td (' + pdfEscape(points) + ') Tj ET',
      'BT /F1 8 Tf 0.35 0.42 0.45 rg 48 82 Td (REFERENCE : ' + pdfEscape(reference) + ') Tj ET',
      'BT /F1 8 Tf 0.35 0.42 0.45 rg 175 48 Td (Presentez cette carte a un agent SmartStop pour verifier sa validite.) Tj ET'
    ];
    if (jpeg) commands.push('q 105 0 0 105 430 180 cm /Im1 Do Q');
    else commands.push('BT /F1 9 Tf 0.35 0.42 0.45 rg 435 230 Td (QR Code non disponible) Tj ET');

    var content = commands.join('\n');
    var enc = new TextEncoder();
    var contentBytes = enc.encode(content);
    var objects = [];
    objects[1] = enc.encode('<< /Type /Catalog /Pages 2 0 R >>');
    objects[2] = enc.encode('<< /Type /Pages /Kids [3 0 R] /Count 1 >>');
    objects[3] = enc.encode('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 420] /Resources << /Font << /F1 4 0 R >> ' + (jpeg ? '/XObject << /Im1 5 0 R >> ' : '') + '>> /Contents ' + (jpeg ? '6' : '5') + ' 0 R >>');
    objects[4] = enc.encode('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>');

    var streamHeader = enc.encode('<< /Length ' + contentBytes.length + ' >>\nstream\n');
    var streamFooter = enc.encode('\nendstream');
    var contentObj = concatBytes([streamHeader, contentBytes, streamFooter]);

    if (jpeg) {
      var imgHead = enc.encode('<< /Type /XObject /Subtype /Image /Width ' + canvas.width + ' /Height ' + canvas.height + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + jpeg.length + ' >>\nstream\n');
      var imgObj = concatBytes([imgHead, jpeg, enc.encode('\nendstream')]);
      objects[5] = imgObj;
      objects[6] = contentObj;
    } else {
      objects[5] = contentObj;
    }

    var parts = [enc.encode('%PDF-1.4\n%\xE2\xE3\xCF\xD3\n')];
    var offsets = [0];
    var position = parts[0].length;
    for (var n = 1; n < objects.length; n++) {
      offsets[n] = position;
      var head = enc.encode(n + ' 0 obj\n');
      var tail = enc.encode('\nendobj\n');
      parts.push(head, objects[n], tail);
      position += head.length + objects[n].length + tail.length;
    }
    var xrefOffset = position;
    var xref = 'xref\n0 ' + objects.length + '\n0000000000 65535 f \n';
    for (var j = 1; j < objects.length; j++) xref += String(offsets[j]).padStart(10, '0') + ' 00000 n \n';
    xref += 'trailer\n<< /Size ' + objects.length + ' /Root 1 0 R >>\nstartxref\n' + xrefOffset + '\n%%EOF';
    parts.push(enc.encode(xref));
    return concatBytes(parts);
  }

  function concatBytes(parts) {
    var length = parts.reduce(function (sum, part) { return sum + part.length; }, 0);
    var result = new Uint8Array(length);
    var offset = 0;
    parts.forEach(function (part) { result.set(part, offset); offset += part.length; });
    return result;
  }

  async function downloadCard(button) {
    var article = button.closest('article');
    var card = article && article.querySelector('.smartpass-card');
    if (!card) throw new Error('Carte SmartPass+ introuvable.');
    if (card.querySelector('[data-pass-token]') && !card.querySelector('.smartpass-qr canvas')) {
      await new Promise(function (resolve) { setTimeout(resolve, 500); });
    }
    var bytes = makePdfBytes(card);
    var blob = new Blob([bytes], { type: 'application/pdf' });
    var url = URL.createObjectURL(blob);
    var link = document.createElement('a');
    link.href = url;
    link.download = 'SmartPass-Plus.pdf';
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
  }

  document.addEventListener('click', function (event) {
    var target = event.target;
    if (!target || !target.closest) return;
    var printButton = target.closest('[data-print-pass]');
    var saveButton = target.closest('[data-save-pass]');
    if (!printButton && !saveButton) return;
    if (saveButton) {
      var oldText = saveButton.textContent;
      saveButton.disabled = true;
      saveButton.textContent = 'Préparation du PDF…';
      downloadCard(saveButton).catch(function (error) {
        alert(error.message || 'Erreur lors de la création du PDF.');
      }).finally(function () {
        saveButton.disabled = false;
        saveButton.textContent = oldText;
      });
      return;
    }
    window.print();
  });
})();
