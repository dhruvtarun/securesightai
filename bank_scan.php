<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Bank Scan — Secure SightAi</title>
  <link rel="stylesheet" href="assets/styles.css">
  <?php include 'parts/css.php'; ?>
</head>

<body>
  <?php include 'parts/navbar.php'; ?>

  <main class="wrap">
    <section class="panel">
      <h2 class="section-title">Bank / UPI Scan</h2>
      <p class="muted">You may provide any one of: a UPI ID, an Account number + IFSC, or a UPI-linked Mobile number. The scanner will run the checks appropriate to the input you provide. Account-holder verification requires bank/Razorpay APIs and user consent (if keys configured).</p>

      <form id="bank-scan-form" class="row g-3" action="bank_scan_submit.php" method="post">
        <div class="col-md-6">
          <label for="upi" class="form-label">UPI ID (e.g. user@bank)</label>
          <input id="upi" name="upi" class="form-control" placeholder="user@bank">
        </div>

        <div class="col-md-6">
          <label for="mobile" class="form-label">UPI-linked Mobile Number</label>
          <input id="mobile" name="mobile" class="form-control" placeholder="10-digit mobile" inputmode="numeric">
        </div>

        <div class="col-md-6">
          <label for="account" class="form-label">Account Number</label>
          <input id="account" name="account" class="form-control" placeholder="Bank account number">
        </div>

        <div class="col-md-6">
          <label for="ifsc" class="form-label">IFSC Code</label>
          <input id="ifsc" name="ifsc" class="form-control" placeholder="e.g. HDFC0001234" style="text-transform:uppercase">
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary">Scan</button>
        </div>
      </form>

      <div id="scan-result" style="margin-top:18px;display:none"></div>

      <script>
        document.getElementById('bank-scan-form').addEventListener('submit', async function(e) {
          e.preventDefault();
          const form = e.currentTarget;
          const data = new FormData(form);
          const resultBox = document.getElementById('scan-result');
          resultBox.style.display = 'block';
          resultBox.innerHTML = '<div class="panel">Scanning…</div>';

          try {
            const resp = await fetch(form.action, {
              method: 'POST',
              body: data
            });
            const json = await resp.json();
            if (!json.success) {
              resultBox.innerHTML = `<div class="panel"><strong>Error:</strong> ${json.error || 'Unknown'}</div>`;
              return;
            }
            const d = json.data;
            // Provide human-friendly summary based on detected scan type
            let header = `<h3>Lookup Results</h3><p class="small-note">Scan type: ${d.scan_type || 'unknown'}</p>`;
            let html = `<div class=\"panel\">`;
            html += header;
            html += `<dl class=\"row\">`;
            html += `<dt class=\"col-3\">UPI ID</dt><dd class=\"col-9\">${d.upi || '-'} </dd>`;
            html += `<dt class=\"col-3\">UPI Username</dt><dd class=\"col-9\">${d.upi_username || '-'} </dd>`;
            html += `<dt class=\"col-3\">UPI Domain</dt><dd class=\"col-9\">${d.upi_domain || '-'} </dd>`;
            if (d.upi_info) {
              html += `<dt class=\\"col-3\\">Guessed Bank</dt><dd class=\\"col-9\\">${d.upi_info.guessed_bank || 'Unknown'}</dd>`;
            }
            html += `<dt class=\"col-3\">Mobile</dt><dd class=\"col-9\">${d.mobile || '-'} </dd>`;
            html += `<dt class=\"col-3\">Account (masked)</dt><dd class=\"col-9\">${d.account_masked || '-'} </dd>`;
            html += `<dt class=\"col-3\">IFSC</dt><dd class=\"col-9\">${d.ifsc || '-'} </dd>`;

            if (d.ifsc_info) {
              html += `<dt class=\"col-3\">Bank</dt><dd class=\"col-9\">${d.ifsc_info.BANK} — ${d.ifsc_info.BRANCH}</dd>`;
              html += `<dt class=\"col-3\">Address</dt><dd class=\"col-9\">${d.ifsc_info.ADDRESS}</dd>`;
              html += `<dt class=\"col-3\">State</dt><dd class=\"col-9\">${d.ifsc_info.STATE}</dd>`;
            }

            if (d.notes) {
              html += `<dt class=\"col-3\">Notes</dt><dd class=\"col-9\">${d.notes}</dd>`;
            }

            html += `</dl></div>`;
            resultBox.innerHTML = html;
          } catch (err) {
            resultBox.innerHTML = `<div class=\"panel\"><strong>Error:</strong> ${err.message}</div>`;
          }
        });
      </script>

    </section>
  </main>

  <?php include 'parts/footer.php'; ?>
  <?php include 'parts/js.php'; ?>
</body>

</html>