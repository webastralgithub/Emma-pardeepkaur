<div id="online_training" class="tabcontent">
    <h2>Online Training</h2>
    <div class="online_training_courses">
        <div class="online_training_courses_inner">

            <?php 
                $current_user_id = get_current_user_id();
                $enrolled_courses_list = learndash_get_user_course_access_list($current_user_id);
              //  echo"<pre>"; print_r($enrolled_courses_list); echo"</pre>";
                $args = array(
                    'post_type' => 'sfwd-courses',
                    'tax_query' => array(
                        array(
                            'taxonomy' => 'ld_course_category',
                            'field' => 'slug',
                            'terms' => 'online-training',
                        ),
                    ),
                    'posts_per_page' => -1,
                    'orderby' => 'title',   // Order by post title
                    'order' => 'ASC',       // ASC = A to Z
                );

                $query = new WP_Query($args);


                if ($query->have_posts()) {
                    while ($query->have_posts()) {
                        $query->the_post();

                        $course_id = get_the_ID();

                      //   echo"<pre>"; print_r($course_id); echo"</pre>";

                        $get_course_od = ld_update_course_access( get_current_user_id(), $course_id );
                        
                        $user_course_progress = learndash_user_get_course_progress($current_user_id, $course_id);

                        $course_lessons = learndash_get_course_lessons_list($course_id);
                        $incomplete_lesson_permalink = '';
                        // Check if course is "in_progress"
                        if ($user_course_progress['status'] === 'in_progress' && !empty($course_lessons)) {
                            if (!empty($user_course_progress['lessons'])) {
                                foreach ($course_lessons as $lesson) {
                                    $lesson_id = $lesson['post']->ID;

                                    if (empty($user_course_progress['lessons'][$lesson_id])) {
                                        $incomplete_lesson_permalink = get_permalink($lesson_id); 
                                        break;
                                    }
                                }
                            }
                        }
                    //    echo"<pre>"; print_r($user_course_progress['status']); echo"</pre>";

                        if ($user_course_progress['status'] === 'in_progress' && !empty($incomplete_lesson_permalink)) {
                            $course_url = $incomplete_lesson_permalink;
                        } else {
                            $course_url = get_the_permalink();
                        }
                // if (!empty($user_course_progress) && isset($user_course_progress['status']) && $user_course_progress['status'] === 'completed') {
                //     $button_text = "Course Completed";
                // } elseif (in_array($course_id, $enrolled_courses_list)) {
                //     $button_text = "Continue Course";
                // } else {
                //     $button_text = "Enroll Now";
                // }

                if (!empty($user_course_progress) && isset($user_course_progress['status']) && $user_course_progress['status'] === 'completed') {
                    $button_text = "Course Completed";
                } elseif (!empty($user_course_progress) && isset($user_course_progress['status']) && $user_course_progress['status'] === 'in_progress') {
                    $button_text = "Continue Course";
                } elseif (!empty($user_course_progress) && isset($user_course_progress['status']) && $user_course_progress['status'] === 'not_started') {
                    $button_text = "Enroll Now";
                }
                        
                        $get_settings = learndash_get_setting(get_the_ID());
                        $price_type = $get_settings['course_price_type'];
                        if($price_type === 'paynow'){
                            $price_type = 'Paid';
                        }
                        $featured_image_url = get_the_post_thumbnail_url(get_the_ID(), 'full');
                        ?>

                        <div class="online_courses">
                            <div class="online_courses_img">
                                <img src="<?php echo $featured_image_url;?>" alt="">
                            </div>

                            <div class="online_course_data">
                                <div classs="online_course_custom_text">
                                <div class="online_course_name">
                                    <span><?php echo the_title();?></sapn>
                                </div>
                               </div>
                                <div class="online_training_claim">
                                    <a href="<?php echo $course_url;?>"><button><?php echo $button_text;?></button></a>
                                    <div class="online_training_price"><?php echo ucfirst($price_type);?></div>
                                </div>
                            </div>                
                        </div>
                        <?php
                    }
                }else{
                   echo '<div class="alert alert-warning coming-soon-online-traning"> <i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <span>Coming Soon!</span></div>';
                }
        ?>

    </div>             
</div>