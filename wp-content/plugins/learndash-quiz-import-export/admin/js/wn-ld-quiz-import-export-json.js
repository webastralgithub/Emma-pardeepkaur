jQuery( document ).ready( function( $ ) {

	var fileType  = $( '#ld_qie_upload_json_file' );
	var inputFile = $( '#ldqie_import_file' );
	var importBtn = $( '#import_button' );

    $('#ldqie_import_other_files_form').on('submit', function(e) {
    	e.preventDefault();

        var formData = new FormData(this);

        $.ajax({
            url: WN_LD_QIE_Vars.ajaxurl,
            type: 'POST',
            data: formData,
            cache: false,
            dataType: 'json',
            contentType: false,
            processData: false,
            beforeSend: function (jqXHR, settings) {
                $('#ld_qie_loader_spinner').show();
                $('#ld_qie_import_others_messages').html('');
            },
            success: function (data, textStatus, jqXHR) {
                console.log( data );
                if ( data == 0 ){
                    $( '#ld_qie_import_others_messages' ).html( WN_LD_QIE_Vars.err_msg1 ).slideDown( 500 );
                    $( '#ld_qie_import_others_messages' ).removeClass( 'success_msg' ); 
                    $( '#ld_qie_import_others_messages' ).addClass( 'error_msg' ); 
                    $( '#ld_qie_import_others_messages' ).delay( 2000 ).slideUp();;
                    return;
                } else if ( data.success == true ){
                    $( '#ld_qie_import_others_messages' ).html( WN_LD_QIE_Vars.success_msg ).slideDown( 500 );
                    $( '#ld_qie_import_others_messages' ).removeClass( 'error_msg' ); 
                    $( '#ld_qie_import_others_messages' ).addClass( 'success_msg' );
                	$( '#ld_qie_import_others_messages' ).delay( 2000 ).slideUp();
                }
            },
            error: function (jqXHR, textStatus, errorThrown) {
                // console.log( errorThrown );
                // console.log( textStatus );
                // console.log( jqXHR.responseJSON.error );
                $( '#ld_qie_import_others_messages' ).html( jqXHR.responseJSON.error ).slideDown( 500 );
                $( '#ld_qie_import_others_messages' ).removeClass( 'success_msg' ); 
                $( '#ld_qie_import_others_messages' ).addClass( 'error_msg' ); 
                $( '#ld_qie_import_others_messages' ).delay( 4000 ).slideUp();

            },
            complete: function (jqXHR, textStatus) {
                $( '#ld_qie_loader_spinner' ).hide();
                $( '#ldqie_import_other_files_form span' ).html('');
                inputFile.val('');
            }
    	});
	});
	
	if ( $('#ld_qie_import_others_messages').text() === '' ){
        $( '#ld_qie_import_others_messages' ).hide();
    }
});

