<h2>Refer a Teacher</h2>
<div class="refer_a_teacher_content">
	<div class="refer_inner">
		<div class="refer_icon">
			<img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/refer_icon.png';?>">
		</div>
		<div class="refer_icon_text">
			<h3>Share Math & Movement!</h3>
		</div>
		<form method="post">
			<div class="enter_email_input">
				<input type="text" name="refer_teacher_email" class="refer_teacher_email" placeholder="Enter email addresses, separated by commas…">
			</div>

			<div id="refer_success_message"></div>

			<div class="send_reference_btn">
				<input type="submit" name="send_reference_btn" value="SEND" class="send_reference_btn">
			</div>
		</form>
	</div>
</div>

<div class="modal fade" id="refer-confirmation-modal" tabindex="-1" aria-labelledby="refer-confirmation-modalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-body">
	  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
	  	<h3 class="confirmation-message-title"></h3>
        <div class="confirmation-message"></div>
      </div>
    </div> 
  </div>
</div>

<script>
jQuery(document).ready(function($){
    $('input[name="send_reference_btn"]').click(function(e){
        e.preventDefault();
        $('.loader_div').show();

        var send_refer_mail = $('input[name="refer_teacher_email"]').val().trim();

        // Optional: Basic front-end format validation (improve UX)
        if (send_refer_mail === '') {
            $('#refer_success_message').html('<div class="alert alert-danger my-3 text-center" role="alert">Please enter at least one email address.</div>');
            $('.loader_div').hide();
            return;
        }

        $.ajax({
            type: "POST",
            url: mathandmovementAjaxScript,
            data: {
                action: "send_refer_mail",
                refer_teacher_email: send_refer_mail
            },
            success: function (response) {
                response = JSON.parse(response);
                var msg_class = response.status === 'success' ? 'alert-success' : 'alert-danger';
                var success_msg = '<div class="alert ' + msg_class + ' my-3 text-center" style="display:flex; align-items:center; justify-content:center; gap:4px;" role="alert" id="refer_status_message"><span>✓</span> ' + response.message + '</div>';
                $('#refer_success_message').html(success_msg);

				if (response.status === 'success') {
                    $('input[name="refer_teacher_email"]').val('');
                }
					setTimeout(function() {
						$('#refer_status_message').fadeOut('slow', function() {
							$(this).remove();
						});
					}, 10000);

                $('.loader_div').hide();
            }
        });
    });
});

</script>