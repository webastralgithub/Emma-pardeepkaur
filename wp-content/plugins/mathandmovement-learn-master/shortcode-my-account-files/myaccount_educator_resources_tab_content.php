<?php 
global $wpdb; 

$educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
$educator_class_id = $educator_last_selected_class_id;

$educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw))); 
?>
<div id="resources" class="tabcontent">
    <div class="students_header">
        <div class="custom-mutiple-class-with-headiing">
                <h2>Resources</h2>
                    <div class="multiple_classroom_data">
                        <select id="get_multi_class_id" data-page-type="resources">
                        <option selected="" disabled="">Change Classroom</option>
                            <?php 
                                foreach ($educator_class_ids as $educator_class_info) {
                                    $single_class_data = get_term($educator_class_info);
                                    ?>
                                <option <?php echo ($educator_class_id == $single_class_data->term_id) ? 'selected' : '';?> value='<?php echo $single_class_data->term_id; ?>'><?php echo $single_class_data->name; ?></option>
                                <?php  }
                            ?>
                                    
                        </select>
                    </div>
        </div>
        <!-- <div class="go_back"><span class="tablinks see_all_students" onclick="open_main_tab(event, 'students')">Go Back to All Students</span>
        </div> -->
    </div>

    <div class="resources_content">
        <!-- =====resources-video-box==== -->
        <div class="resources_video_box resources_content_same">
            <div class="resources_video_box_inner">
                <h3>Student Brain Breaks</h3>
                <?php
                $accessToken = 'b0453b253494725a96c133d729676cef'; // Replace with your Vimeo API Access Token
                $albumId = '11454606'; // Replace with the Album ID (or Folder ID)

                function fetchAlbumItems($accessToken, $albumId, $page = 1) {
                    $apiUrl = "https://api.vimeo.com/albums/{$albumId}/videos?page={$page}&per_page=50";
                    
                    // Set headers for authentication
                    $headers = [
                        "Authorization: Bearer {$accessToken}",
                        "Content-Type: application/json",
                    ];

                    // cURL request
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $apiUrl);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                    
                    $response = curl_exec($ch);
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);

                    if ($httpCode == 200) {
                        return json_decode($response, true);
                    } else {
                        // Handle errors
                        die("Error fetching data from Vimeo API: HTTP Code {$httpCode}");
                    }
                }

                // Function to fetch all videos in an album
                function fetchAllAlbumItems($accessToken, $albumId) {
                    $allItems = [];
                    $page = 1;

                    do {
                        $albumData = fetchAlbumItems($accessToken, $albumId, $page);
                        
                        if (isset($albumData['data'])) {
                            $allItems = array_merge($allItems, $albumData['data']);
                        }

                        // Increment the page number
                        $page++;
                        $hasMore = isset($albumData['paging']['next']) && $albumData['paging']['next'];
                    } while ($hasMore);

                    return $allItems;
                }
                $playlistItems = fetchAllAlbumItems($accessToken, $albumId);

                /*** FUNCTION TO GET THE MATERIAL OF THE SELECTED COURSE ***/

                $my_courses = get_user_meta(get_current_user_id(), "self_enroll_courses");

                $educator_self_courses_classes = get_all_educator_self_courses(get_current_user_id(), $educator_class_id);
                $course_ids = explode(',', $educator_self_courses_classes);
           
                $course_id = isset($_GET['course_id']) 
                ? $_GET['course_id'] 
                : (isset($course_ids[0]) ? $course_ids[0] : '');

                $output = array();
                // Output course materials
                $course_post = get_post($course_id);
                if ($course_post && in_array($course_post->post_type, learndash_get_post_types(), true)) {
                    $course_atts = array('post_id' => $course_id, 'autop' => 'true');
                    $course_materials_out = '';

                    $course_context = learndash_get_post_type_key($course_post->post_type);
                    $course_materials = learndash_get_setting($course_atts['post_id']);

                    if (isset($course_materials[$course_context . '_materials_enabled']) && 'on' === $course_materials[$course_context . '_materials_enabled']) {
                        if (isset($course_materials[$course_context . '_materials']) && !empty($course_materials[$course_context . '_materials'])) {
                            $course_materials_out = wp_specialchars_decode(strval($course_materials[$course_context . '_materials']), ENT_QUOTES);

                            if ('true' === $course_atts['autop']) {
                                $course_materials_out = wpautop($course_materials_out);
                                preg_match_all('/<a\s+(?:[^>]*?\s+)?href="([^"]+)"/i', $course_materials_out, $matches);

                            }
                        }
                    }

                    if (!empty($course_materials_out)) {
                        $output[] = array(
                            'href'=>$matches[1],
                            'worksheet_title' => get_field('worksheet_title',$course_id),
                            'worksheet_description' => get_field('worksheet_description',$course_id),
                        );
                    }
                }

                // Output lesson materials
                $lessons = learndash_get_course_lessons_list($course_id);

                foreach ($lessons as $key => $lesson) {
                    $post = get_post($lesson['id']);

                    if (!$post) {
                        wp_die();
                    }

                    if (in_array($post->post_type, learndash_get_post_types(), true)) {
                        $atts = array('post_id' => $lesson['id'], 'autop' => 'true'); // Set default values for $atts
                        $materials_out = '';

                        $context = learndash_get_post_type_key($post->post_type);

                        $materials = learndash_get_setting($atts['post_id']);
                        if (isset($materials[$context . '_materials_enabled']) && 'on' === $materials[$context . '_materials_enabled']) {
                            if (isset($materials[$context . '_materials']) && !empty($materials[$context . '_materials'])) {
                                $materials_out = wp_specialchars_decode(strval($materials[$context . '_materials']), ENT_QUOTES);

                                if ('true' === $atts['autop']) {
                                    $materials_out = wpautop($materials_out);
                                    preg_match_all('/<a\s+(?:[^>]*?\s+)?href="([^"]+)"/i', $materials_out, $matches);
                                }
                            }
                        }
                                         

                        if (!empty($materials_out)) {
                            $output[] = array(
                                    'href'=>$matches[1],
                                    'worksheet_title' => get_field('worksheet_title',$lesson['id']),
                                    'worksheet_description' => get_field('worksheet_description',$lesson['id']),
                                );
                        }
                    }
                }
                ?>

                <div class="video_section">
                        <!-- videos_here -->
                        <div class="video_section_inner">
                                <div class="right_video_section" id="right_video_section">

                                    <?php 
                                    $get_selected_video = get_user_meta(get_current_user_id(),'selected_resourse_video',true);
                                    $get_selected_image = get_user_meta(get_current_user_id(),'selected_resourse_image',true);
                                    
                                if($get_selected_video){ $src = $get_selected_video; } else { $src= $playlistItems['0']['player_embed_url']; } ?>
                                            
                                    <div class="video-container-16-9" style="height:0px;padding-bottom:56.4%;position:relative;width:100%;">
                                    <input type="hidden" id="share_image_url" value="<?php echo $get_selected_image; ?>">   
                                    <iframe id="right_video_iframe" src="<?php echo $src;?>" title="Vimeo video player" frameborder="0" scrolling="no" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen>&nbsp;</iframe>
                                    </div>
                                </div>
                                <hr>
                                <div class="left_video_section">
                                        <div class="left_video_slider">

                                            <?php
                                           
                                            foreach ($playlistItems as $item) {
                
                                                // Extract video details from Vimeo API response
                                                $title = htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); // Sanitize title
                                                $videoId = $item['uri']; // Extract video URI
                                                $videoId = str_replace('/videos/', '', $videoId); 
                                                $embedUrl = $item['player_embed_url']; // Vimeo embed URL
                                                $thumbnailUrl = $item['pictures']['sizes'][0]['link']; // Fetch the smallest thumbnail URL

                                                echo '
                                                <div class="resources_videos" data-embed-url="' . $embedUrl . '" data-image-url="' . $thumbnailUrl . '" data-educator-id="' . get_current_user_id() . '">
                                                    <img src="' . $thumbnailUrl . '" alt="' . $title . '" class="thumb-v">
													<img src="/wp-content/plugins/mathandmovement-learn-master/assets/img/play-thumb-over.svg" alt="play" class="play-over">
													<img src="/wp-content/plugins/mathandmovement-learn-master/assets/img/play-v.svg" alt="play" class="thumb-player-icons">
                                                </div>';
                                            }

                                            ?>

                                        </div>
                                </div>
                        </div>
                </div>
                <div class="student_resource_vid_btn">
                        <button id="send_resource_video" data-educator-id="<?php echo get_current_user_id();?>" data-class-id="<?php echo $educator_class_id; ?>">SEND TO STUDENTS</button>
                </div>
            </div>
        </div>

        <!-- ==========RECENT-RESEARCH-RESOURCES-BOX========== -->
        <div class="recent_research_resources resources_content_same">
                <div class="recent_research_resources_inner">
                    <div class="inner_resent_resource_header">
                        <h3>Recent Research On <br> Movement-Based Learning</h3>
                        <a href="https://mathandmovement.com/blog/" target="_blank"><button class="view_all_articles_btn">View All Articles</button></a>
                    </div>
                        <div class="recent_researches">
                                <?php 
                                $blogs = get_funmath_blogs();
                                if (!empty($blogs)) {
                                    foreach ($blogs as $blog) {
                                        $blog_image = !empty($blog->image)
                                            ? esc_url($blog->image)
                                            : wp_upload_dir()['baseurl'] . '/2024/10/white-Stacked-Logo.-blue-background-02.webp';
                                        ?>
                                        <div class="recent_research_content">
                                            <div class="recent_research_img">
                                                <img src="<?php echo $blog_image; ?>" alt="">
                                            </div>
                                            <div class="recent_research_text">
                                                <h3 class="recent_research_text_heading"><?php echo esc_html($blog->title); ?></h3>
                                                <span class="recent_research_date"><?php echo date('F j, Y', strtotime($blog->date)); ?></span>
                                                <p><?php echo wp_kses_post($blog->excerpt); ?></p>
                                                <a href="<?php echo esc_url($blog->link); ?>">
                                                    <button class="recent_reacrch_read">Read More &#187;</button>
                                                </a>
                                            </div>
                                        </div>
                                        <?php
                                    }
                                } else {
                                    echo '<p>No blogs found or failed to fetch.</p>';
                                }

                                ?>

                                
                        </div>
                </div>
        </div>

        <!-- =====================Upcomg events box================== -->
        <div class="recent_upcoming_events resources_content_same">
            <div class="upcoming_events_inner">
                <h3>Upcoming Events</h3>
                <div class="events_calender">
                    <p>Discover a range of webinars and professional development workshops on our events page. We offer one-hour workshops each month on various educational topics. Our most popular webinar topic is <a href="https://mathandmovement.com/kinesthetic-strategies-to-boost-math-outcomes-webinar/">Kinesthetic Strategies to Boost Math Outcomes</a>.</p>
                    <p>Many of our webinars are free or low-cost, making it easy to learn more about movement-based learning teaching strategies and receive professional development teaching credit.</p> 
                    <p>Find upcoming webinars and events by clicking below!</p>
                    <button onclick='window.open("https://mathandmovement.com/calendar/", "_blank")'>View Our Workshops</button>
                </div>
            </div>
        </div>

        <!-- ========resource table box========= -->
        <div class="resources_table resources_content_same">
            <div class="resources_table_inner">
                <div class="resoures_table_heading">
                    <h3>Downloadables</h3>
                    <?php 
                    $student_courses_strCheck = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $educator_class_id);
                    $student_courses = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $educator_class_id);
                    $educator_class = get_user_meta(get_current_user_id(),"educator_classes",true);
                   ?>
                    <form action="" class="downloadables_form">
                        <select style="max-width:240px;" class="resources_download_mat" name="resources_download_mat" id="resources_download_mat" current-user-id="<?php echo get_current_user_id()?>" onchange="resourceDownloadableCourse(event)">
                        <?php 
                        if(!empty($student_courses) && $student_courses_strCheck):
                                $course_ids = explode(',', $student_courses);
                                foreach($course_ids as $course_id) { ?>
                                    <option <?php echo (isset($_GET['course_id']) && $_GET['course_id']== $course_id) ? "selected" : null; ?> value="<?php echo $course_id;?>"><?php echo get_field( "mat_name", $course_id);?></option>
                                <?php
                               // }
                            }
                        endif; ?>
                        </select>
                    </form>
                </div>
                <div class="downloadables_middle">
                    <div class="search-downloadables">
                        <input type="text" id="searchInput" placeholder="search downloadables">
                        <button id="searchDownloads">Search</button>
                    </div>
                </div>
                <div class="downloadables_table" id="downloadablesTable">
                    <?php 
                  
                    if(!empty($output)):

                        $course_data = get_post($course_id);

                        $custom_worksheet_title = get_field('worksheet_title',$course_id);

                        $custom_worksheet_description = get_field('worksheet_description',$course_id);

                        $custom_course_grade_level = get_field('custom_course_grade_level',$course_id);

                        $material_name = get_field('mat_name',$course_id);

                        $thumbnail_id = get_post_meta($course_id, '_thumbnail_id', true);

                        if ($thumbnail_id) {
                            $course_image =  wp_get_attachment_image($thumbnail_id, 'thumbnail');
                        } else {
                            $course_image = '<img src="' . esc_url(home_url('/wp-content/uploads/2024/06/current_course.png')) . '" alt="Static Image" class="attachment-thumbnail size-thumbnail">';
                        }

                        foreach ($output as $course_material) {
                             $worksheet_title = $course_material['worksheet_title'];
                            $material_description = $course_material['worksheet_description'];

                            foreach($course_material['href'] as $href){
                                echo '<div class="downloadables_table_inner">
                                    <div class="downloadables_table_inner-custom">
                                        <div class="downloadables_table_img">'.$course_image.'</div>
                                        <div class="downloadables_table_content">
                                            <h2>'.$worksheet_title.'</h2>
                                            <p>'.$material_description.'</p>
                                            <div class="downloadables_table_content_inner">
                                            
                                                <div class="downloadables_table_data row">
                                                        <span class="enter_data_here">Mat: '.$material_name.'</span>
                                                        <span class="custom-grade-level">Grades: '.$custom_course_grade_level.'</span>
                                                        <span class="custom-grade-level">Type: '.$custom_worksheet_title.'</span>
                                                        <span class="custom-grade-level">Description: '.$custom_worksheet_description.'</span>
                                                </div>
                                            </div>
                                        </div>
                                      </div>  
                                        <div class="downloadables_table_download_btn">
                                            <a href="'.$href.'" target="_blank"><button>Download</button></a>
                                        </div>
                                    </div>';
                            }
                        }
                    endif; ?>
                    <div id='noResultsMessage' style='display:none'><i>There is no Material Available.</i></div>
                </div>
            </div>
        </div>
        
        <!-- ================Resources Positive Affirmation================ -->
        <div class="resources_affirmation resources_content_same">
            <div class="resources_affirmation_inner">
                <h3>Positive Affirmations</h3>
                <div class="resources_affirmation_slider">
                    <?php
                    $image_folder_path = MATHANDMOVEMENT_LEARNMASTER_PATH.'assets/affirmations';
                    $image_urls = array();

                    $image_files = glob($image_folder_path . '/*.jpg');

                    foreach ($image_files as $image_file) {
                        $image_urls[] = MATHANDMOVEMENT_DIR_PATH. 'assets/affirmations/' . basename($image_file);
                    }
                    ?>
                    <div class="affirmations-gallery">
                        <?php foreach ($image_urls as $image_url): ?>
                            <img class="affirmation-single-image" src="<?php echo $image_url; ?>" alt="Gallery Image">
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============downloadables_grants=========== -->
        <div class="resources_grants resources_content_same">
            <div class="resources_grants_inner">
                <h3>Grants</h3>
                <div class="resources_grant_box_parent">
                    <div class="resources_grants_content">
                        <div class="resources_grants_box">
                            <h4>Grant Templates</h4>
                            <p>Click here to view our Grant Templates and find examples for writing your own grants. </p>
                            <button>
                                    <a href="https://mathandmovement.com/grants/"><i class="fa fa-external-link" aria-hidden="true"></i></a>
                            </button>
                        </div>
                    </div>
                    <div class="resources_grants_content">
                        <div class="resources_grants_box">
                            <h4>Grant Finder</h4>
                            <p>Click here to go to our current grant finder.</p>
                            <button>
                                <a href="https://mathandmovement.com/grant-finder/"><i class="fa fa-external-link" aria-hidden="true"></i></a>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!------------------------- ERROR POP UP HTML -------------------------------->
        <div class="modal fade remarks_model show" id="errassessmentkModal" tabindex="-1" aria-labelledby="errassessmentkModalLabel" aria-modal="true" role="dialog">
            <div class="modal-dialog asssesment_modal_dialog_popup errassessmentkModal">
                <div class="modal-content modal-content_assessment_popup">
                    <div class="pre_assesmeny_popup_outer">
                        <button type="button" class="btn-close remarks_close_btn remarks_close_btn_assessment" data-bs-dismiss="modal" aria-label="Close"></button>
                        <div class="pre_assesmeny_popup">
                            <p id="modal-err-text-body" ></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script type="text/javascript">
    jQuery('.affirmations-gallery').slick({
    infinite: true,
    speed: 300,
    slidesToShow: 1,
    slidesToScroll: 1,
    responsive: [
        {
        breakpoint: 1024,
        settings: {
            slidesToShow: 1,
            slidesToScroll: 1,
            infinite: true,
            arrows: true
        }
        },
        {
        breakpoint: 600,
        settings: {
            slidesToShow: 1,
            slidesToScroll: 1,
            infinite: true,
            arrows: true
        }
        },
        {
        breakpoint: 480,
        settings: {
            slidesToShow: 1.5,
            slidesToScroll: 1,
            infinite: true,
            arrows: true
        }
        }
    ]
    });


jQuery(document).ready(function($) {

    $(".resources_videos").click(function(){
        $('.loader_div').show();
        var embed_url = $(this).data('embed-url');
        var image_url = $(this).data('image-url');
        var educatorID = $(this).data('educator-id');
        
        $('#share_image_url').val(image_url);
        $('#right_video_iframe').attr('src', embed_url).show();
        $('#right_video_placeholder').hide();

        $.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "save_selected_educator_video_resource",
                educatorID: educatorID,
                embedUrl: embed_url,
                imageUrl: image_url
            },
            success: function(response) {
                $('.loader_div').hide();
            }
        });
    });


    //SEND THE VIDEO TO THE STUDENTS

    $("#send_resource_video").click(function(event){
        event.preventDefault();
        $('.loader_div').show();
        var videosrc = $('#right_video_iframe').attr('src');
        var get_share_image_url = $('#share_image_url').val();
        var educatorID = $(this).data('educator-id');
        var selectedClassID = $(this).data('class-id');

        if(videosrc && educatorID){

            $.ajax({
                type: "post",
                url: mathandmovementAjaxScript,
                data: {
                    action: "send_source_video_to_students",
                    educatorID,
                    selectedClassID,
                    videosrc,
                    get_share_image_url
                },
                success: function(response) {
                    var response =JSON.parse(response);
                    if(response.success !=""){
                        $('#modal-err-text-body').text(response.success);
                        $('#errassessmentkModal').modal('show');
                    }
                    $('.loader_div').hide();
                }
            });

        }


    });
});


function resourceDownloadableCourse(event){
        event.preventDefault();
        jQuery('.loader_div').show();

        var currentUrl = window.location.href;
        var updatedUrl;
        if(currentUrl.includes('course_id')){
            var queryParams = new URLSearchParams(window.location.search);
            queryParams.set("course_id", event.target.value);
            history.replaceState(null, null, "?"+queryParams.toString());
            window.location.reload();
            return false;
        }else{
            updatedUrl = currentUrl+'&course_id='+event.target.value;
        }
        window.location.href = updatedUrl;
    }

    document.getElementById('searchDownloads').addEventListener('click', function() {
        var searchInput = document.getElementById('searchInput').value.toLowerCase();
        var downloadablesTable = document.getElementById('downloadablesTable');
        var materials = downloadablesTable.getElementsByClassName('downloadables_table_inner');
        var noResultsMessage = document.getElementById('noResultsMessage');
        noResultsMessage.style.display = 'none';

        var found = false;

        for (var i = 0; i < materials.length; i++) {
            var material = materials[i];
            var materialName = material.getElementsByClassName('enter_data_here')[0].innerText.toLowerCase();
            var materialTitle = material.getElementsByTagName('h2')[0].innerText.toLowerCase();
            var materialDescription = material.getElementsByTagName('p')[0].innerText.toLowerCase();

            if (materialName.includes(searchInput) || materialTitle.includes(searchInput) || materialDescription.includes(searchInput)) {
                material.style.display = '';
                found = true;
            } else {
                material.style.display = 'none';
            }
        }

        if (!found) {
            noResultsMessage.style.display = 'block';
        } else {
            noResultsMessage.style.display = 'none';
        }
    });
</script>