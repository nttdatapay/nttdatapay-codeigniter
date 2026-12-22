<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Response</title>
    <style>
        :root {
            --primary: #0b5fff;
            --primary-dark: #0a4fd1;
            --text: #1f2430;
            --muted: #6b7280;
            --bg: #f3f5f9;
            --card-bg: #ffffff;
            --border: #e2e5eb;
            --success: #1a8f4c;
            --success-bg: #e6f6ec;
            --danger: #d93025;
            --danger-bg: #fbe9e7;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg);
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: var(--text);
            padding: 24px;
        }

        .card {
            width: 100%;
            max-width: 400px;
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            padding: 36px 32px;
        }

        .brand {
            display: block;
            max-width: 154px;
            height: auto;
            margin: 0 auto 20px;
        }

        h1 {
            text-align: center;
            font-size: 20px;
            margin: 0 0 4px;
        }

        .subtitle {
            text-align: center;
            color: var(--muted);
            font-size: 13px;
            margin: 0 0 20px;
        }

        .status-pill {
            display: block;
            width: fit-content;
            margin: 0 auto 24px;
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-pill.success {
            color: var(--success);
            background: var(--success-bg);
        }

        .status-pill.failure {
            color: var(--danger);
            background: var(--danger-bg);
        }

        .summary {
            border: 1.5px solid var(--border);
            border-radius: 10px;
            background: #fafbfc;
            padding: 16px 18px;
            margin-bottom: 24px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            padding: 6px 0;
        }

        .summary-row:not(:last-child) {
            border-bottom: 1px solid var(--border);
        }

        .summary-row .label {
            color: var(--muted);
        }

        .summary-row .value {
            font-weight: 600;
        }

        .btn-link {
            display: block;
            width: 100%;
            text-align: center;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            color: #fff;
            background: var(--primary);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s ease, transform 0.05s ease;
        }

        .btn-link:hover {
            background: var(--primary-dark);
            color: #fff;
        }

        .btn-link:active {
            transform: translateY(1px);
        }

        .toggle-json {
            display: block;
            width: 100%;
            margin-top: 14px;
            margin-bottom: 14px;
            padding: 10px;
            font-size: 13px;
            font-weight: 600;
            color: var(--primary);
            background: transparent;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            cursor: pointer;
        }

        .toggle-json:hover {
            border-color: var(--primary);
        }

        #responseJson {
            display: none;
            margin: 0 0 14px;
            max-height: 260px;
            overflow: auto;
            background: #11161f;
            color: #d7dde5;
            font-family: 'Cascadia Code', Consolas, monospace;
            font-size: 12px;
            line-height: 1.5;
            padding: 14px;
            border-radius: 10px;
            white-space: pre-wrap;
            word-break: break-word;
        }
    </style>
</head>

<body>
    <div class="card">
        <img class="brand" src="https://in.nttdatapay.com/docs/adaptis-light-theme.webp" alt="NTT DATA Payment Services">
        <h1>Payment Response</h1>
        <p class="subtitle">Here are the details of your transaction</p>

        <span class="status-pill <?= $result['success'] ? 'success' : 'failure' ?>">
            <?= $result['success'] ? 'Transaction Successful' : 'Transaction Failed' ?>
        </span>

        <div class="summary">
            <div class="summary-row">
                <span class="label">Status Code</span>
                <span class="value"><?= esc((string) ($result['statusCode'] ?? 'N/A')) ?></span>
            </div>
            <div class="summary-row">
                <span class="label">Transaction Id</span>
                <span class="value"><?= esc((string) ($result['merchTxnId'] ?? 'N/A')) ?></span>
            </div>
            <div class="summary-row">
                <span class="label">Transaction Date</span>
                <span class="value"><?= esc((string) ($result['merchTxnDate'] ?? 'N/A')) ?></span>
            </div>
            <div class="summary-row">
                <span class="label">Bank Transaction Id</span>
                <span class="value"><?= esc((string) ($result['bankTxnId'] ?? 'N/A')) ?></span>
            </div>
            <div class="summary-row">
                <span class="label">Amount</span>
                <span class="value">&#8377;<?= esc((string) ($result['amount'] ?? 'N/A')) ?></span>
            </div>
        </div>

        <button id="toggleJsonBtn" class="toggle-json" onclick="toggleJson()">Show JSON Response</button>
        <pre id="responseJson"><?= esc($responseJson) ?></pre>

        <a href="<?= esc(url_to('PayController::index')) ?>" class="btn-link">New Payment</a>
    </div>

    <script>
        function toggleJson() {
            const pre = document.getElementById("responseJson");
            const btn = document.getElementById("toggleJsonBtn");
            const isHidden = pre.style.display !== "block";
            pre.style.display = isHidden ? "block" : "none";
            btn.textContent = isHidden ? "Hide JSON Response" : "Show JSON Response";
        }
    </script>
</body>

</html>
