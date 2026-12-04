<style>
/* BoostonCP License View Component Styling */
.bst-lic-container {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    color: #e2e8f0;
    margin-top: 15px;
    margin-bottom: 30px;
}
.bst-lic-card {
    background: linear-gradient(135deg, #0b1120 0%, #0f172a 50%, #020617 100%);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.6), 0 0 35px -10px rgba(0, 97, 255, 0.2);
    position: relative;
    overflow: hidden;
}
.bst-lic-card::before {
    content: '';
    position: absolute;
    top: -50px;
    right: -50px;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(0, 243, 255, 0.15) 0%, transparent 70%);
    pointer-events: none;
}
.bst-lic-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 25px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
}
.bst-lic-title-group h3 {
    margin: 0 0 6px 0;
    font-size: 1.45rem;
    font-weight: 800;
    color: #ffffff;
    display: flex;
    align-items: center;
    gap: 10px;
    letter-spacing: -0.5px;
}
.bst-lic-title-group h3 i {
    color: #00f3ff;
}
.bst-lic-subtitle {
    margin: 0;
    font-size: 0.88rem;
    color: #94a3b8;
    font-weight: 500;
}
.bst-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 50px;
    font-size: 0.78rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.bst-status-active {
    background: rgba(16, 185, 129, 0.12);
    color: #34d399;
    border: 1px solid rgba(16, 185, 129, 0.35);
    box-shadow: 0 0 15px rgba(16, 185, 129, 0.2);
}
.bst-status-suspended {
    background: rgba(239, 68, 68, 0.12);
    color: #f87171;
    border: 1px solid rgba(239, 68, 68, 0.35);
}
.bst-pulse-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: currentColor;
    animation: bst-pulse 2s infinite;
}
@keyframes bst-pulse {
    0% { transform: scale(0.95); opacity: 0.7; }
    50% { transform: scale(1.3); opacity: 1; box-shadow: 0 0 10px currentColor; }
    100% { transform: scale(0.95); opacity: 0.7; }
}

/* License Key Monospace Box */
.bst-key-box {
    background: rgba(0, 0, 0, 0.55);
    border: 1px solid rgba(0, 243, 255, 0.25);
    border-radius: 14px;
    padding: 16px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 25px 0;
    position: relative;
    box-shadow: inset 0 2px 10px rgba(0,0,0,0.5);
}
.bst-key-label {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: #64748b;
    margin-bottom: 4px;
}
.bst-key-value {
    font-family: "JetBrains Mono", Consolas, Monaco, "Courier New", monospace;
    font-size: 1.15rem;
    font-weight: 800;
    color: #00f3ff;
    letter-spacing: 1px;
    word-break: break-all;
}
.bst-copy-btn {
    background: linear-gradient(135deg, #0061ff 0%, #60efff 100%);
    border: none;
    color: #020617;
    font-weight: 800;
    font-size: 0.82rem;
    padding: 10px 18px;
    border-radius: 10px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.25s ease;
    white-space: nowrap;
}
.bst-copy-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 243, 255, 0.4);
    color: #000;
}

/* Specs Grid */
.bst-grid-specs {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 25px;
}
.bst-spec-item {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 12px;
    padding: 14px 18px;
}
.bst-spec-label {
    font-size: 0.75rem;
    color: #94a3b8;
    margin-bottom: 5px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.bst-spec-label i {
    color: #38bdf8;
}
.bst-spec-val {
    font-size: 0.95rem;
    font-weight: 700;
    color: #f1f5f9;
}

/* Terminal Window Mockup */
.bst-terminal {
    background: #020617;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 14px;
    margin: 25px 0;
    overflow: hidden;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
}
.bst-terminal-bar {
    background: rgba(255, 255, 255, 0.05);
    padding: 10px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}
.bst-terminal-dots {
    display: flex;
    gap: 6px;
}
.bst-terminal-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
}
.bst-dot-red { background: #ef4444; }
.bst-dot-yellow { background: #f59e0b; }
.bst-dot-green { background: #10b981; }
.bst-terminal-title {
    font-size: 0.75rem;
    color: #64748b;
    font-family: monospace;
    font-weight: 700;
}
.bst-terminal-body {
    padding: 18px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    overflow-x: auto;
}
.bst-terminal-code {
    font-family: "JetBrains Mono", Consolas, Monaco, monospace;
    font-size: 0.85rem;
    color: #a7f3d0;
    margin: 0;
    white-space: nowrap;
}
.bst-terminal-code span.cmd { color: #f43f5e; font-weight: bold; }
.bst-terminal-code span.flag { color: #38bdf8; }

/* Reissue Box */
.bst-reissue-box {
    background: rgba(15, 23, 42, 0.6);
    border: 1px dashed rgba(56, 189, 248, 0.3);
    border-radius: 14px;
    padding: 20px;
    margin-top: 25px;
}
.bst-reissue-box h5 {
    color: #38bdf8;
    font-size: 1.05rem;
    font-weight: 800;
    margin-top: 0;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.bst-input-group {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 15px;
}
.bst-input-group input {
    background: rgba(0, 0, 0, 0.4);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 8px;
    padding: 10px 14px;
    color: #fff;
    font-size: 0.88rem;
    flex: 1;
    min-width: 180px;
}
.bst-input-group input:focus {
    outline: none;
    border-color: #00f3ff;
    box-shadow: 0 0 10px rgba(0, 243, 255, 0.3);
}
.bst-btn-reissue {
    background: #0284c7;
    border: none;
    color: #fff;
    font-weight: 700;
    font-size: 0.88rem;
    padding: 10px 20px;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.2s;
}
.bst-btn-reissue:hover {
    background: #0369a1;
}

/* Quick Footer Links */
.bst-quick-links {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
}
.bst-quick-link {
    color: #94a3b8;
    font-size: 0.82rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: color 0.2s;
}
.bst-quick-link:hover {
    color: #00f3ff;
    text-decoration: none;
}
</style>

<div class="bst-lic-container">
    <div class="bst-lic-card">
        <!-- HEADER -->
        <div class="bst-lic-header">
            <div class="bst-lic-title-group">
                <h3><i class="fas fa-shield-alt"></i> BoostonCP License Orchestrator</h3>
                <p class="bst-lic-subtitle">Tier: <strong>{$license.package_name}</strong> | High-Performance Server License</p>
            </div>
            <div>
                {if $license.status eq 'active'}
                    <span class="bst-status-badge bst-status-active">
                        <span class="bst-pulse-dot"></span> Active &amp; Valid
                    </span>
                {else}
                    <span class="bst-status-badge bst-status-suspended">
                        <i class="fas fa-pause-circle"></i> {$license.status|capitalize}
                    </span>
                {/if}
            </div>
        </div>

        {if $reissue_success}
            <div class="alert alert-success" style="margin-top: 20px; background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #34d399;">
                <i class="fas fa-check-circle me-1"></i> License Server IP / Domain was updated successfully!
            </div>
        {/if}
        {if $reissue_error}
            <div class="alert alert-danger" style="margin-top: 20px; background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #f87171;">
                <i class="fas fa-exclamation-triangle me-1"></i> {$reissue_error}
            </div>
        {/if}

        <!-- LICENSE KEY MONOSPACE DISPLAY -->
        <div class="bst-key-box">
            <div>
                <div class="bst-key-label"><i class="fas fa-key me-1"></i> Official License Key</div>
                <div class="bst-key-value" id="bstLicenseKeyText">{$license.license_key}</div>
            </div>
            <div>
                <button type="button" class="bst-copy-btn" onclick="bstCopyKey('{$license.license_key}', this)">
                    <i class="fas fa-copy"></i> <span>Copy Key</span>
                </button>
            </div>
        </div>

        <!-- SPECIFICATIONS GRID -->
        <div class="bst-grid-specs">
            <div class="bst-spec-item">
                <div class="bst-spec-label"><i class="fas fa-network-wired"></i> Bound IPv4 Address</div>
                <div class="bst-spec-val">{if $license.ipv4_address}{$license.ipv4_address}{else}<span style="color: #64748b;">Any / Floating</span>{/if}</div>
            </div>
            <div class="bst-spec-item">
                <div class="bst-spec-label"><i class="fas fa-globe"></i> Bound Hostname / Domain</div>
                <div class="bst-spec-val">{if $license.domain}{$license.domain}{else}<span style="color: #64748b;">Not Bound</span>{/if}</div>
            </div>
            <div class="bst-spec-item">
                <div class="bst-spec-label"><i class="fas fa-calendar-alt"></i> Expiration Date</div>
                <div class="bst-spec-val">{if $license.expires_at}{$license.expires_at}{else}<span style="color: #10b981;">Perpetual / Lifetime</span>{/if}</div>
            </div>
            <div class="bst-spec-item">
                <div class="bst-spec-label"><i class="fas fa-sync-alt"></i> Billing Cadence</div>
                <div class="bst-spec-val">{if $license.billing_cycle}{$license.billing_cycle|capitalize}{else}Standard{/if}</div>
            </div>
        </div>

        <!-- 1-LINE INSTALLATION TERMINAL COMMAND -->
        <div class="bst-terminal">
            <div class="bst-terminal-bar">
                <div class="bst-terminal-dots">
                    <span class="bst-terminal-dot bst-dot-red"></span>
                    <span class="bst-terminal-dot bst-dot-yellow"></span>
                    <span class="bst-terminal-dot bst-dot-green"></span>
                </div>
                <div class="bst-terminal-title">1-Line Production Server Deployment Command</div>
                <div></div>
            </div>
            <div class="bst-terminal-body">
                <p class="bst-terminal-code">
                    <span class="cmd">curl</span> -sSL https://get.boostoncp.com/install.sh | <span class="cmd">sudo bash</span> -s -- <span class="flag">--license=</span>{$license.license_key}
                </p>
                <button type="button" class="bst-copy-btn" style="padding: 7px 14px; font-size: 0.78rem;" onclick="bstCopyKey('curl -sSL https://get.boostoncp.com/install.sh | sudo bash -s -- --license={$license.license_key}', this)">
                    <i class="fas fa-terminal"></i> <span>Copy Command</span>
                </button>
            </div>
        </div>

        <!-- CLIENT REISSUE FORM (If allowed) -->
        {if $allow_reissue}
            <div class="bst-reissue-box">
                <h5><i class="fas fa-exchange-alt"></i> Reissue / Bind to New Server IP</h5>
                <p style="margin: 0; font-size: 0.85rem; color: #94a3b8;">
                    Moving your server? Update your server's public IPv4 address or hostname below. Changes take effect on the licensing network immediately.
                </p>
                <form method="post" action="">
                    <input type="hidden" name="boostoncp_reissue_action" value="reissue_ip">
                    <div class="bst-input-group">
                        <input type="text" name="boostoncp_new_ip" placeholder="New Server IPv4 (e.g. 192.0.2.1)" value="{$license.ipv4_address}">
                        <input type="text" name="boostoncp_new_domain" placeholder="New Hostname / Domain (e.g. cp.yourdomain.com)" value="{$license.domain}">
                        <button type="submit" class="bst-btn-reissue">
                            <i class="fas fa-save me-1"></i> Update Server Binding
                        </button>
                    </div>
                </form>
            </div>
        {/if}

        <!-- QUICK LINKS -->
        <div class="bst-quick-links">
            <a href="{$docs_url}" target="_blank" class="bst-quick-link">
                <i class="fas fa-book"></i> Installation Docs
            </a>
            <a href="{$api_docs_url}" target="_blank" class="bst-quick-link">
                <i class="fas fa-code"></i> Developer API Hub
            </a>
            <a href="https://boostoncp.com" target="_blank" class="bst-quick-link">
                <i class="fas fa-external-link-alt"></i> BoostonCP Official
            </a>
        </div>
    </div>
</div>

<script>
function bstCopyKey(text, btnElement) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function() {
            bstShowCopied(btnElement);
        });
    } else {
        var textArea = document.createElement("textarea");
        textArea.value = text;
        textArea.style.position = "fixed";
        textArea.style.left = "-999999px";
        textArea.style.top = "-999999px";
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            bstShowCopied(btnElement);
        } catch (err) {}
        textArea.remove();
    }
}

function bstShowCopied(btnElement) {
    var span = btnElement.querySelector('span');
    var icon = btnElement.querySelector('i');
    var originalText = span ? span.innerText : '';
    var originalClass = icon ? icon.className : '';

    if (span) span.innerText = 'Copied!';
    if (icon) icon.className = 'fas fa-check';

    btnElement.style.background = '#10b981';
    btnElement.style.color = '#ffffff';

    setTimeout(function() {
        if (span) span.innerText = originalText;
        if (icon) icon.className = originalClass;
        btnElement.style.background = '';
        btnElement.style.color = '';
    }, 2000);
}
</script>
