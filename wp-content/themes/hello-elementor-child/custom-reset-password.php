<?php
/**
 * Standalone Custom Reset Password (No LearnDash)
 *
 * HOW TO USE:
 *   1. Add to your child theme's functions.php:
 *        require_once get_stylesheet_directory() . '/custom-reset-password.php';
 *
 *   2. Create a WordPress page (e.g. slug: reset-password).
 *
 *   3. Add the shortcode to that page:
 *        [custom_reset_password]
 *
 *   4. Set your ENCRYPTION_KEY in wp-config.php:
 *        define( 'ENCRYPTION_KEY', 'your-32-char-secret-key-goes-here' );
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// =============================================================================
// CONFIG
// =============================================================================

if ( ! defined( 'ENCRYPTION_KEY' ) ) {
	define( 'ENCRYPTION_KEY', 'your-32-char-secret-key-goes-here' ); // ← Move to wp-config.php
}

// =============================================================================
// 1. ENCRYPTION HELPERS
// =============================================================================

function crp_encrypt(string $data): string {
    $iv_len = openssl_cipher_iv_length('AES-256-CBC');
    $iv     = random_bytes($iv_len);
    $enc    = openssl_encrypt($data, 'AES-256-CBC', ENCRYPTION_KEY, 0, $iv);

    return rtrim(strtr(base64_encode($iv . $enc), '+/', '-_'), '=');
}

function crp_decrypt(string $encrypted): string {
    $data = base64_decode(strtr($encrypted, '-_', '+/'));

    $iv_len = openssl_cipher_iv_length('AES-256-CBC');
    $iv     = substr($data, 0, $iv_len);
    $enc    = substr($data, $iv_len);

    $result = openssl_decrypt($enc, 'AES-256-CBC', ENCRYPTION_KEY, 0, $iv);

    return $result === false ? '' : $result;
}

// =============================================================================
// 2. PROCESS PASSWORD UPDATE (runs on init, before any output)
// =============================================================================

add_action( 'init', function () {

	// Only act when the set-new-password form is submitted
	if (
		! isset( $_POST['crp_new_password'], $_POST['crp_user_login'], $_POST['crp_key'], $_POST['crp_set_nonce'], $_POST['crp_page_url'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['crp_set_nonce'] ) ), 'crp_set_password' )
	) {
		return;
	}

	$login    = sanitize_text_field( wp_unslash( $_POST['crp_user_login'] ) );
	$key      = sanitize_text_field( wp_unslash( $_POST['crp_key'] ) );
	$password = wp_unslash( $_POST['crp_new_password'] ); // intentionally not sanitised – passwords may contain any char
	$page_url = esc_url_raw( wp_unslash( $_POST['crp_page_url'] ) );

	$user = get_user_by( 'login', $login );

	if ( ! $user instanceof WP_User ) {
		wp_safe_redirect( add_query_arg( 'crp_error', 'invalid_user', $page_url ) );
		exit;
	}

	$key_check = check_password_reset_key( $key, $user->user_login );
	if ( is_wp_error( $key_check ) ) {
		wp_safe_redirect( add_query_arg( 'crp_error', 'invalid_key', $page_url ) );
		exit;
	}

	if ( empty( $password ) ) {
		wp_safe_redirect(
			add_query_arg(
				array( 'action' => 'crp_reset', 'key' => $key, 'login' => rawurlencode( crp_encrypt( $login ) ) ),
				$page_url
			)
		);
		exit;
	}

	// All good – update password and redirect
	reset_password( $user, $password );
	wp_safe_redirect( add_query_arg( 'crp_status', 'success', $page_url ) );
	exit;
} );

// =============================================================================
// 3. EMAIL SENDER
// =============================================================================

function crp_send_reset_email( string $user_login, string $page_url ): array {
	// Always return the same generic message to avoid user enumeration
	$ok = array(
		'type'    => 'success',
		'message' => 'If an account with that username or email address exists, an email has been sent with password reset instructions.',
	);

	$user = strpos( $user_login, '@' )
		? get_user_by( 'email', $user_login )
		: get_user_by( 'login', $user_login );

	if ( ! $user instanceof WP_User ) {
		return $ok;
	}

	$reset_key = get_password_reset_key( $user );
	if ( is_wp_error( $reset_key ) ) {
		return $ok;
	}

	$reset_url = add_query_arg(
		array(
			'action' => 'crp_reset',
			'key'    => $reset_key,
			'login'  => rawurlencode( crp_encrypt( $user->user_login ) ),
		),
		$page_url
	);

	$subject = 'Reset Your Password';
	$body    = crp_email_html( $reset_url );
	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
		'From: ' . get_bloginfo( 'name' ) . ' <no-reply@' . wp_parse_url( home_url(), PHP_URL_HOST ) . '>',
	);

	wp_mail( $user->user_email, $subject, $body, $headers );

	return $ok;
}

// =============================================================================
// 4. EMAIL TEMPLATE  (exact original layout)
// =============================================================================

function crp_email_html( string $reset_url ): string {
	return '
<center style="height:100%;">
<div style="font-family:Arial,sans-serif;color:#323333;margin:0;padding:0;height:100%;">
<table width="100%" bgcolor="#f4f4f4" cellpadding="0" cellspacing="0" border="0">
<tr><td style="padding:50px 0">
  <table width="600" align="center" bgcolor="#ffffff" cellpadding="25" cellspacing="0" border="0"
         style="border-radius:5px;max-width:600px;">

    <tr><td height="0" style="height:0;padding:0">&nbsp;</td></tr>

    <!-- Logo -->
    <tr>
      <td align="center">
        <img fetchpriority="high" width="300"
             src="https://mathandmovementonlinelearning.com/wp-content/uploads/2025/04/Menu-Logo.png"
             alt="Math &amp; Movement">
      </td>
    </tr>

    <!-- Body -->
    <tr>
      <td>
        <p style="font-size:14px;font-family:arial;color:#333;line-height:20px;"> Dear Educator,</p>
        <p style="font-size:14px;font-family:arial;color:#333;line-height:20px;">
			We received a request to reset your password for your Math & Movement Online Learning account. 
			If you made this request, please update your password using the button and link below.
        </p>
        <p style="text-align:center;">
          <a href="' . esc_url( $reset_url ) . '"
             target="_blank"
             style="background-color:#4462ad;color:#ffffff;padding:12px 25px;
                    text-decoration:none;border-radius:0;display:inline-block;">
            Reset Password
          </a>
        </p>
        <hr style="border:0;border-top:1px solid #ddd;">
        <p style="font-size:14px;font-family:arial;color:#333;line-height:20px;">
          If you did <strong>not</strong> request a password reset, please secure
          <strong>your account immediately</strong> by updating your password and reviewing your
          account activity. For additional help, contact our support team.
        </p>
        <p style="font-size:14px;font-family:arial;color:#333;line-height:20px;">
          Your security is important to us.<br>The Math &amp; Movement Team
        </p>
      </td>
    </tr>

    <!-- Social icons -->
    <tr>
      <td align="center">
        <table width="150" cellpadding="0" cellspacing="0" border="0">
          <tr>
            <td style="padding:3px 12px" align="center" width="32">
              <a href="https://www.facebook.com/mathandmovement/" target="_blank">
                <img width="32" height="32" alt="Facebook"
                     src="https://mathandmovementonlinelearning.com/wp-content/plugins/mathandmovement-learn-master/assets/socail-img/facebook.png">
              </a>
            </td>
            <td style="padding:3px 12px" align="center" width="32">
              <a href="https://www.instagram.com/mathandmovement/" target="_blank">
                <img width="32" height="32" alt="Instagram"
                     src="https://mathandmovementonlinelearning.com/wp-content/plugins/mathandmovement-learn-master/assets/socail-img/instagram.png">
              </a>
            </td>
            <td style="padding:3px 12px" align="center" width="32">
              <a href="https://twitter.com/MathandMovement" target="_blank">
                <img width="32" height="32" alt="Twitter"
                     src="https://mathandmovementonlinelearning.com/wp-content/plugins/mathandmovement-learn-master/assets/socail-img/twitter.png">
              </a>
            </td>
          </tr>
        </table>
      </td>
    </tr>

    <!-- Copyright -->
    <tr>
      <td align="center">
        <p style="font-size:12px;color:#333;">
          <em>Copyright &copy; 2025 Math &amp; Movement. All rights reserved.</em>
        </p>
      </td>
    </tr>

    <!-- Preferences -->
    <tr>
      <td align="center">
        <p style="font-size:12px;color:#333;">Want to change how you receive these emails?</p>
        <p style="font-size:12px;color:#333;">
          Email us at
          <a href="mailto:support@mathandmovementonlinelearning.com"
             style="color:#4462ad;text-decoration:underline;">
            support@mathandmovementonlinelearning.com
          </a>
          to update your preferences.
        </p>
      </td>
    </tr>

    <tr><td align="center" style="padding:0">&nbsp;</td></tr>

  </table>
</td></tr>
</table>
</div>
</center>';
}

// =============================================================================
// 5. SHORTCODE  [custom_reset_password]
// =============================================================================

add_shortcode( 'custom_reset_password', 'crp_shortcode_output' );

function crp_shortcode_output(): string {
	$status          = array();
	$decrypted_login = '';
	$key             = '';
	$page_url        = get_permalink(); // current page – no hardcoding needed

	// ── A. Handle request-reset form POST ───────────────────────────────────
	if (
		isset( $_POST['crp_user_login'], $_POST['crp_request_nonce'] )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['crp_request_nonce'] ) ), 'crp_request_reset' )
	) {
		$status = crp_send_reset_email(
			trim( sanitize_text_field( wp_unslash( $_POST['crp_user_login'] ) ) ),
			$page_url
		);
	}

	// ── B. Validate reset link (GET action=rp) ───────────────────────────────
	if ( isset( $_GET['action'] ) && 'crp_reset' === $_GET['action'] ) {
		$raw_login = isset($_GET['login']) ? wp_unslash($_GET['login']) : '';
		$decrypted_login = $raw_login ? crp_decrypt( $raw_login ) : '';
		$key             = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
		$user            = $decrypted_login ? get_user_by( 'login', $decrypted_login ) : null;

		if ( $user instanceof WP_User ) {
			$key_check = check_password_reset_key( $key, $user->user_login );
			if ( is_wp_error( $key_check ) ) {
				$status = array( 'type' => 'error', 'message' => 'This reset link has expired or is invalid. Please request a new one.' );
				$decrypted_login = ''; // block the form
			}
		} else {
			$status = array( 'type' => 'error', 'message' => 'Invalid reset link. Please request a new one.' );
		}
	}

	// ── C. Handle errors from the init-level password-update redirect ────────
	if ( ! empty( $_GET['crp_error'] ) ) {
		$errors = array(
			'invalid_user' => 'User not found. Please request a new reset link.',
			'invalid_key'  => 'This reset link has expired. Please request a new one.',
		);
		$code   = sanitize_key( $_GET['crp_error'] );
		$status = array( 'type' => 'error', 'message' => $errors[ $code ] ?? 'Something went wrong.' );
	}

	// ── D. Success after password update ────────────────────────────────────
	if ( isset( $_GET['crp_status'] ) && 'success' === $_GET['crp_status'] ) {

		$status = array(
			'type'    => 'success',
			'message' => 'Your password has been updated. You can now log in.'
		);

		wp_safe_redirect( home_url() );
		exit;
	}


	// ── E. Render ────────────────────────────────────────────────────────────
	$show_set_form     = isset( $_GET['action'] ) && 'crp_reset' === $_GET['action'] && ! empty( $decrypted_login ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$show_success_only = isset( $_GET['crp_status'] ) && 'success' === $_GET['crp_status']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	ob_start();
	?>
	<div class="learndash-wrapper">
		<div id="learndash-reset-password-wrapper">

			<?php if ( ! empty( $status ) ) : ?>
				<?php
				learndash_get_template_part(
					'modules/alert.php',
					array(
						'type'    => $status['type'],
						'icon'    => 'alert',
						'message' => $status['message'],
					),
					true
				);
				?>
			<?php endif; ?>

			<?php if ( $show_set_form ) : ?>
				<?php /* ---- Set new password form ---- */ ?>
				<div class="d-flex align-items-end flex-column login-main-con">

					<section class="login_header">
						<div class="login-logo">
							<img decoding="async" loading="lazy"
								 src="https://mathandmovementonlinelearning.com/wp-content/plugins/mathandmovement-learn-master/assets/default-icon/mathandmovement-admin-logo.svg"
								 alt="">
						</div>
					</section>

					<div class="form-login-steps">
						<div class="custom_login_heading">
							<h2><?php esc_html_e( 'Change Password', 'learndash' ); ?></h2>
						</div>

						<form action="" method="POST" class="login-step-from set-new-pass">

							<div class="form-floating login-step-forms-input-wrapper">
								<input type="password"
									   name="crp_new_password"
									   id="user_new_password"
									   class="form-control"
									   placeholder="<?php esc_attr_e( 'New Password', 'learndash' ); ?>" />
								<label for="user_new_password">
									<?php esc_html_e( 'Set new password', 'learndash' ); ?>
								</label>
							</div>

							<input type="hidden" name="crp_user_login" value="<?php echo esc_attr( $decrypted_login ); ?>" />
							<input type="hidden" name="crp_key"        value="<?php echo esc_attr( $key ); ?>" />
							<input type="hidden" name="crp_page_url"   value="<?php echo esc_url( $page_url ); ?>" />

							<?php wp_nonce_field( 'crp_set_password', 'crp_set_nonce' ); ?>

							<div class="login-step-forms-input-wrapper-btn">
								<input type="submit"
									   value="<?php esc_attr_e( 'Reset Password', 'learndash' ); ?>" />
							</div>
						</form>
					</div><!-- /.form-login-steps -->

					<div class="student-footer-image">
						<a href="https://mathandmovementonlinelearning.com">
							<img src="https://mathandmovementonlinelearning.com/wp-content/plugins/mathandmovement-learn-master/assets/img/FERPA.png" alt="FERPA">
						</a>
						<a href="https://mathandmovementonlinelearning.com">
							<img src="https://mathandmovementonlinelearning.com/wp-content/plugins/mathandmovement-learn-master/assets/img/COPPA.png" alt="COPPA">
						</a>
					</div>

					<div class="return_to_home_btn_btm">
						<a href="https://mathandmovementonlinelearning.com">
							Return to www.mathandmovementonlinelearning.com
						</a>
					</div>

				</div><!-- /.login-main-con -->

				<style>
					html, body, #content, .page-content          { height: 100%; }
					.learndash-wrap,
					.learndash-wrapper,
					#learndash-reset-password-wrapper             { height: 100%; }
					.form-login-steps                             { position: relative; display: block; width: 100%; }
				</style>

		        <?php elseif ( ! $show_success_only ) : ?>
				<?php /* ---- Request-reset-email form ---- */ ?>

				<div class="d-flex align-items-end flex-column login-main-con">

					<!-- HEADER (same as set password) -->
					<section class="login_header">
						<div class="login-logo">
							<img decoding="async" loading="lazy"
								src="https://mathandmovementonlinelearning.com/wp-content/plugins/mathandmovement-learn-master/assets/default-icon/mathandmovement-admin-logo.svg"
								alt="">
						</div>
					</section>

					<!-- CENTER FORM -->
					<div class="form-login-steps">
						<div class="custom_login_heading">
							<h2><?php esc_html_e( 'Reset Password', 'learndash' ); ?></h2>
						</div>

						<form action="" method="POST" class="login-step-from">

							<div class="form-floating login-step-forms-input-wrapper">
								<input type="text"
									name="crp_user_login"
									id="user_login"
									autocapitalize="off"
									autocomplete="off"
									class="form-control"
									placeholder="<?php esc_attr_e( 'Username or Email Address', 'learndash' ); ?>" />
								<label for="user_login">
									<?php esc_html_e( 'Username or Email Address', 'learndash' ); ?>
								</label>
							</div>

							<?php wp_nonce_field( 'crp_request_reset', 'crp_request_nonce' ); ?>

							<div class="login-step-forms-input-wrapper-btn">
								<input type="submit"
									value="<?php esc_attr_e( 'Reset Password', 'learndash' ); ?>" />
							</div>

						</form>
						<div class="back-to-login-btn"><a href="#" onclick="location='https://mathandmovementonlinelearning.com/?tab=login_educator'">Back to login</a></div>
					</div>

					<!-- FOOTER (same as set password) -->
					<div class="student-footer-image">
						<a href="https://mathandmovementonlinelearning.com">
							<img src="https://mathandmovementonlinelearning.com/wp-content/plugins/mathandmovement-learn-master/assets/img/FERPA.png" alt="FERPA">
						</a>
						<a href="https://mathandmovementonlinelearning.com">
							<img src="https://mathandmovementonlinelearning.com/wp-content/plugins/mathandmovement-learn-master/assets/img/COPPA.png" alt="COPPA">
						</a>
					</div>

					<div class="return_to_home_btn_btm">
						<a href="https://mathandmovementonlinelearning.com">
							Return to www.mathandmovementonlinelearning.com
						</a>
					</div>

				</div>

				<style>
					html, body, #content, .page-content { height: 100%; }
					.learndash-wrap,
					.learndash-wrapper,
					#learndash-reset-password-wrapper { height: 100%; }
					.form-login-steps { width: 100%; }
				</style>

				<?php endif; ?>

		</div><!-- /#learndash-reset-password-wrapper -->
	</div><!-- /.learndash-wrapper -->
	<?php

	return ob_get_clean();
}