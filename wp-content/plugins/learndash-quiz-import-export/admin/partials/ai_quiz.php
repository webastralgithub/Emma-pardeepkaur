<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$key = trim(get_option('ld_qie_sc_ai_quiz_app_key', ''));
wp_enqueue_script(
    'wn-ai-quiz-app-connect',
    WN_LD_QUIZ_IMPORT_EXPORT_URL . 'admin/js/app-connect.js',
    ['jquery'],
    WN_LD_QUIZ_IMPORT_EXPORT_VERSION,
    true
);

wp_localize_script(
    'wn-ai-quiz-app-connect',
    'AI_Quiz',
    [
        'nonce' => wp_create_nonce('app-connection'),
        'ajax_url' => admin_url('admin-ajax.php')
    ]
);

?>
<div class="ai-connection-wrapper">
    <div class="alert alert-success" style="display:none;"></div>
    <div class="alert alert-error" style="display:none;"></div>
    <div class="ai-connection-header">
        <h2>EzQuizzes Integration</h2>
        <p class="ai-subtext">Connect your website with the EzQuizzes App to enable quiz generation and import quiz directly from <a href="https://ezquizzes.co/" class="woo-ai-q-link" target="_blank">WooNinjas EzQuizzes Site </a> in a single click.</p>
    </div>

    <div class="ai-connection-status">
        <p>Connection Status:</p>
        <span id="ai-status" class="status <?php echo $key ? 'connected' : 'disconnected'; ?>"><?php echo $key ? 'Connected' : 'Disconnected'; ?></span>
    </div>

    <button id="ai-connect-btn" class="<?php echo $key ? 'disconnect' : ''; ?> ai-button"><?php echo $key ? 'Disconnect App' : 'Connect App'; ?></button>

    <!-- Confirmation Bar -->
    <div id="disconnect-confirm" class="disconnect-bar hidden">
        <span>Are you sure you want to disconnect?</span>
        <div class="disconnect-buttons">
            <button id="confirm-disconnect" class="confirm-btn">Yes, Disconnect</button>
            <button id="cancel-disconnect" class="cancel-btn">Cancel</button>
        </div>
    </div>
</div>

<style>
    .ai-connection-wrapper {
        width: 100%;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        padding: 24px;
        border-radius: 12px;
        font-family: "Inter", system-ui, sans-serif;
        box-sizing: border-box;
        padding-bottom: 29px;
    }

    .ai-connection-header h2 {
        margin: 0 0 6px 0;
        margin-top: 20px;
        font-size: 22px;
        color: #111827;
        font-weight: 500;
    }

    .ai-subtext {
        margin: 0 0 20px 0;
        color: #6b7280;
        font-size: 15px;
        margin-top: 16px;
    }

    #ai-status {
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 14px;
        display: inline-block;
        background: #fee2e2;
        color: #991b1b;
        transition: 0.3s ease;
    }

    #ai-status.connected {
        background: #d1fae5;
        color: #065f46;
    }

    #ai-status.connecting {
        background: #fef3c7;
        color: #92400e;
    }

    .ai-button {
        padding: 12px 18px;
        font-size: 15px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: 0.25s ease;
        background: #2563eb;
        color: white;
        width: 180px;
    }

    .ai-button:hover {
        background: #1e40af;
    }

    .ai-button.disconnect {
        background: #dc2626;
    }

    .ai-button.disconnect:hover {
        background: #991b1b;
    }

    /* Confirmation Bar */
    .disconnect-bar {
        margin-top: 20px;
        padding: 16px;
        border-radius: 10px;
        background: #fff7ed;
        border: 1px solid #fed7aa;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: 0.3s ease;
        display: flex;
    }

    .disconnect-bar.hidden {
        display: none;
    }

    .disconnect-bar span {
        color: #7c2d12;
        font-size: 14px;
    }

    .disconnect-buttons {
        display: flex;
        gap: 10px;
    }

    .confirm-btn {
        background: #dc2626;
        color: #fff;
        border: none;
        padding: 8px 14px;
        border-radius: 6px;
        cursor: pointer;
    }

    .confirm-btn:hover {
        background: #991b1b;
    }

    .cancel-btn {
        background: #e5e7eb;
        color: #374151;
        border: none;
        padding: 8px 14px;
        border-radius: 6px;
        cursor: pointer;
    }

    .cancel-btn:hover {
        background: #d1d5db;
    }

    /*  */
    .ai-connection-status {
        gap: 14px;
        display: flex;
        align-items: center;
        margin-top: -16px;
        margin-bottom: 14px;
    }

    .ai-connection-status p {
        color: #3c434a;
        font-size: 14px;
    }
</style>

<script>
 
    /*
    document.addEventListener("DOMContentLoaded", function() {
        const statusEl = document.getElementById("ai-status");
        const buttonEl = document.getElementById("ai-connect-btn");
        const confirmBar = document.getElementById("disconnect-confirm");
        const confirmBtn = document.getElementById("confirm-disconnect");
        const cancelBtn = document.getElementById("cancel-disconnect");

        // Main button click
        buttonEl.addEventListener("click", function() {
            // If already connected -> ask confirmation
            if (buttonEl.classList.contains("disconnect")) {
                confirmBar.classList.remove("hidden");
                return;
            }


            // Connecting state
            statusEl.textContent = "Connecting...";
            statusEl.className = "status connecting";

            buttonEl.textContent = "Connecting...";
            buttonEl.disabled = true;

            setTimeout(() => {
                statusEl.textContent = "Connected";
                statusEl.className = "status connected";

                buttonEl.textContent = "Disconnect App";
                buttonEl.classList.add("disconnect");
                buttonEl.disabled = false;

            }, 1500);
        });


        // Confirm disconnect
        confirmBtn.addEventListener("click", function() {
            statusEl.textContent = "Disconnected";
            statusEl.className = "status disconnected";

            buttonEl.textContent = "Connect App";
            buttonEl.classList.remove("disconnect");

            confirmBar.classList.add("hidden");
        });

        // Cancel disconnect
        cancelBtn.addEventListener("click", function() {
            confirmBar.classList.add("hidden");
        });


    });
    */
</script>