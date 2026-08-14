(function( $ ) { 'use strict';
    $( document ).ready( function() {
        var LD_CIE_Admin = {
            init: function() {
                $('#ld_cie_upload_file_form').on('submit', LD_CIE_Admin.uploadFileForm);
            },
            escapeHtml: function( value ) {
                return $( '<div />' ).text( value == null ? '' : String( value ) ).html();
            },
            normalizeImportResults: function( response ) {
                var nestedData = response && typeof response === 'object' && response.data ? response.data : {};

                return {
                    message: response && response.message ? response.message : '',
                    courses: Array.isArray( response && response.c_ids ) ? response.c_ids :
                        ( Array.isArray( nestedData.c_ids ) ? nestedData.c_ids :
                            ( Array.isArray( nestedData.courses ) ? nestedData.courses : [] ) ),
                    lessons: Array.isArray( response && response.l_ids ) ? response.l_ids :
                        ( Array.isArray( nestedData.l_ids ) ? nestedData.l_ids :
                            ( Array.isArray( nestedData.lessons ) ? nestedData.lessons : [] ) ),
                    topics: Array.isArray( response && response.t_ids ) ? response.t_ids :
                        ( Array.isArray( nestedData.t_ids ) ? nestedData.t_ids :
                            ( Array.isArray( nestedData.topics ) ? nestedData.topics : [] ) )
                };
            },
            buildImportLogMarkup: function( results ) {
                var courses = Array.isArray( results.courses ) ? results.courses : [];
                var lessons = Array.isArray( results.lessons ) ? results.lessons : [];
                var topics = Array.isArray( results.topics ) ? results.topics : [];
                var summary = [];
                var content = '';

                if ( courses.length ) {
                    summary.push( courses.length + ' course' + ( courses.length === 1 ? '' : 's' ) );
                }

                if ( lessons.length ) {
                    summary.push( lessons.length + ' lesson' + ( lessons.length === 1 ? '' : 's' ) );
                }

                if ( topics.length ) {
                    summary.push( topics.length + ' topic' + ( topics.length === 1 ? '' : 's' ) );
                }

                if ( summary.length ) {
                    content += '<p>' + LD_CIE_Admin.escapeHtml( summary.join( ', ' ) ) + ' imported.</p>';
                } else if ( results.message ) {
                    content += '<p>' + LD_CIE_Admin.escapeHtml( results.message ) + '</p>';
                }

                if ( courses.length ) {
                    content += '<h4>Imported courses</h4><ul>';

                    courses.forEach( function( course ) {
                        var courseName = course && typeof course === 'object' ? course.name : '';
                        var courseLink = course && typeof course === 'object' ? course.link : '';
                        var courseId = course && typeof course === 'object' ? course.id : course;

                        if ( ! courseName ) {
                            courseName = courseId ? 'Course #' + courseId : 'Imported course';
                        }

                        if ( courseLink ) {
                            content += '<li><a href="' + LD_CIE_Admin.escapeHtml( courseLink ) + '">' + LD_CIE_Admin.escapeHtml( courseName ) + '</a></li>';
                        } else {
                            content += '<li>' + LD_CIE_Admin.escapeHtml( courseName ) + '</li>';
                        }
                    } );

                    content += '</ul>';
                }

                return content;
            },
            LoadProgressBar: function( response ) {
                const progressBar = document.querySelector( '.progress-bar' );
                const progressBarText = document.querySelector( '.progress-bar__text' );
                const progressBarContainer = document.querySelector( '.progress-bar__container' );
                const log = document.querySelector( '.import_logs' );
                const progressBarStates = [ 25, 45, 65, 85, 100 ];
                const results = LD_CIE_Admin.normalizeImportResults( response );
                let time = 0;
                let endState = 100;

                if ( ! progressBar || ! progressBarText || ! progressBarContainer || ! log ) {
                    return;
                }

                const completeProgress = () => {
                    progressBarText.style.display = 'initial';
                    progressBarContainer.style.boxShadow = '0 0 5px #4895ef';
                    $( log ).html( LD_CIE_Admin.buildImportLogMarkup( results ) );
                    $( log ).slideDown( 500 );
                };

                if ( typeof gsap === 'undefined' ) {
                    completeProgress();
                    return;
                }

                progressBarStates.forEach( state => {
                  let randomTime = Math.floor( Math.random() * 1000 );
                  setTimeout( () => {
                    if( state == endState ) {
                      gsap.to( progressBar, {
                        x: `${state}%`,
                        duration: 1,
                        backgroundColor: '#4895ef',
                        onComplete: completeProgress
                      });
                    } else {
                      gsap.to(progressBar, {
                        x: `${state}%`,
                        duration: 1,
                      });
                    }
                  }, randomTime + time);
                  time += randomTime;
                })
            },
            uploadFileForm: function(e) {
                e.preventDefault();
                
                var fileInput = $(this).find('#ldcie_import_file')[0];
                if (fileInput && fileInput.files && fileInput.files[0]) {
                    var file = fileInput.files[0];
                    var ext = file.name.split('.').pop().toLowerCase();
                    var importType = $(this).find('input[name="import_type"]').val();
                    
                    if (importType === 'json' && ext !== 'json') {
                        $('#ld_cie_import_messages').html('Invalid format! Please upload JSON file only.').slideDown(500);
                        setTimeout(function() { $('#ld_cie_import_messages').slideUp(); }, 4000);
                        return;
                    }
                    
                    if (importType === 'excel' && ext !== 'xls' && ext !== 'xlsx') {
                        $('#ld_cie_import_messages').html('Invalid format! Please upload XLS/XLSX file only.').slideDown(500);
                        setTimeout(function() { $('#ld_cie_import_messages').slideUp(); }, 4000);
                        return;
                    }

                    if (importType === 'docx' && ext !== 'docx') {
                        $('#ld_cie_import_messages').html('Invalid format! Please upload DOCX file only.').slideDown(500);
                        setTimeout(function() { $('#ld_cie_import_messages').slideUp(); }, 4000);
                        return;
                    }
                }
                
                var formData = new FormData(this);
                $.ajax({
                    url: LDCIEVars.ajaxurl,
                    type: 'POST',
                    data: formData,
                    cache: false,
                    dataType: 'json',
                    contentType: false,
                    processData: false,
                    beforeSend: function (jqXHR, settings) {
                        $('#ld_cie_loader_spinner').show();
                        $('#ld_cie_import_messages').html('');
                    },
                    success: function (data, textStatus, jqXHR) {
                        
                        if ( data == 0 ){
                            $( '#ld_cie_import_messages' ).html( LDCIEVars.err_msg1 ).slideDown( 500 );
                            $( '#ld_cie_import_messages' ).delay( 2000 ).slideUp();
                            return;
                        } else if ( data.success == true ){
                            $( '#ld_cie_import_step1' ).delay( 200 ).slideUp();      
                            $( '#ld_cie_import_step2' ).delay( 1000 ).slideDown();
                            LD_CIE_Admin.LoadProgressBar( data );
                        }else{
                            $( '#ld_cie_import_messages' ).html( data.message ).slideDown( 500 );
                            $( '#ld_cie_import_messages' ).delay( 6000 ).slideUp();
                            console.log( data );
                        }
                    },
                    error: function (jqXHR, textStatus, errorThrown) {
                        // console.log( errorThrown );
                        // console.log( jqXHR.responseJSON.message );
                        // console.log( textStatus );
                        var responseMessage = jqXHR.responseJSON && jqXHR.responseJSON.message ? jqXHR.responseJSON.message : LDCIEVars.err_msg2;
                        $( '#ld_cie_import_messages' ).html( responseMessage ).slideDown( 500 );
                        $( '#ld_cie_import_messages' ).delay( 4000 ).slideUp();;

                    },
                    complete: function (jqXHR, textStatus) {
                        $( '#ld_cie_loader_spinner' ).hide();
                    }
                });
            },
        };

        LD_CIE_Admin.init();
        
        $( '#ldcie_import_file' ).each( function() {
            var $input   = $( this ),
                $label   = $input.next( 'label' ),
                labelVal = $label.html();

            $input.on( 'change', function( e )
            {
                var fileName = '';

                if( this.files && this.files.length > 1 )
                    fileName = ( this.getAttribute( 'data-multiple-caption' ) || '' ).replace( '{count}', this.files.length );
                else if( e.target.value )
                    fileName = e.target.value.split( '\\' ).pop();

                if( fileName )
                    $label.find( 'span' ).html( fileName );
                else
                    $label.html( labelVal );
            });

            // Firefox bug fix
            $input
                .on( 'focus', function(){ $input.addClass( 'has-focus' ); })
                .on( 'blur', function(){ $input.removeClass( 'has-focus' ); });
        });

        if ( $('#ld_cie_import_messages').text() === '' ){
            $( '#ld_cie_import_messages' ).hide();
        }
    
        // Toggle settings description.
        $( document ).ready(function() {
            $(".qst-mrk-tbl-ldcie svg, .qst-mrk-tbl-ldcie i").click(function(){
                $(this).parent('.qst-mrk-tbl-ldcie label').next('p.description').fadeToggle();
            });
        });
    });
})( jQuery );
