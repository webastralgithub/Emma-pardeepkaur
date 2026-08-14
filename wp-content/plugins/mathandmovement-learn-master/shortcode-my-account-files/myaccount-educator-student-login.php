<div class="d-flex align-items-end flex-column login-main-con">

<?php 
/***************  Account Login-Signup header  ****************/
require_once 'myaccount-educator-student-login-header.php';

/***************  Account Front page  ****************/

if (!isset($_GET['tab']) && !is_user_logged_in()) : ?>
  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        
        <h2>Welcome to the Math & Movement<Br />
          Classroom Portal!</h2>
      </div>
      <div class="custom_login_box">
        <div class="custom_login_box1">
          <div class="custom_login_parent">
            <div class="custom_login_inner_text">

              <h2>I AM AN<br /> EDUCATOR</h2>
            </div>
            <div class="custom_login_inner_button">
              <button onclick="location='<?php echo CURRENT_URL; ?>/?tab=login_educator'" class="custom_login_btn">
                That's Me
              </button>
            </div>

          </div>
        </div>

        <div class="custom_login_box2">
          <div class="custom_login_parent">
            <div class="custom_login_inner_text">
              <h2>I AM A<br />STUDENT</h2>
            </div>
            <div class="custom_login_inner_button">
              <button onclick="location='<?php echo CURRENT_URL; ?>/?tab=login_student'" class="custom_login_btn_2">
                That's Me
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

  <div class="student-footer-image">

    <a href="<?php echo site_url(); ?>"> <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/img/FERPA.png';?>"> </a>
    <a href="<?php echo site_url(); ?>"> <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/img/COPPA.png';?>"> </a>
  </div>
  <div class="agree-tick">
    <p style="text-align: center; font-size: 16px; color: var(--gray); font-weight: 500; font-family: var(--secondary-font);">Third Party Review of Our Classroom Portal Product</p> 
    <p style="text-align: center; font-size: 16px; color: var(--gray); font-weight: 500; font-family: var(--secondary-font);">View Math & Movement’s <a style="text-decoration: underline; color: #4462ad;" href="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/pdf-files/Terms-of-Use.pdf';?>">Terms of Service</a>, <a style="text-decoration: underline; color: #4462ad;" href="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/pdf-files/Privacy-Policy.pdf';?>">Privacy Policy</a>, and <a style="text-decoration: underline; color: #4462ad;" href="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/pdf-files/Direct-Notice.pdf';?>">Direct Notice</a>.</p>
  </div>
  <div class="return_to_home_btn_btm">
    <a href="<?php echo site_url(); ?>">Return to www.mathandmovementonlinelearning.com</a>
  </div>
  </section>

<?php
endif; ?>

<?php
/***************  Account Educator Student Login  ****************/
?>
<?php
if(isset($_GET['tab']) && ($_GET['tab'] == 'login_educator' || $_GET['tab'] == 'login_student')) :
  if ($_GET['tab'] == 'login_student'):
    $type = 'Student';
    $other_type = 'Educator';
    $other_tab = 'login_educator';
  else :
    $type = 'Educator';
    $other_type = 'Student';
    $other_tab = 'login_student';
  endif; ?>

  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2><?php echo $type; ?> Login</h2>
        <p class="go-to-login mt-2"><a href="#" onclick="location='<?php echo CURRENT_URL; ?>/?tab=<?php echo $other_tab; ?>'" class="login-hdng-btn-sm-hd"><?php echo $type == 'Student'?'Not a' : 'Not an';?> <?php echo $type; ?>? Go to <?php echo $other_type; ?> Login &#8594; </a></p>
      </div>

      <div class="form-login-steps">
        <div id="funmath_portal_login_message"></div>
        <form id="educator_student_loginform" class="login-step-from">
           <?php if($_GET['tab'] == 'login_student'){ ?>
              <div class="form-floating login-step-forms-input-wrapper">
               <input type="hidden" name="educator_student_type" value="student"> 
              <input type="text" class="form-control" id="educator_student_login_username" name="educator_student_login_email" placeholder="Username" required />
			   <label for="floatingInput">Username</label>
              </div>
            <?php }else{ ?>
			
            <div class="form-floating login-step-forms-input-wrapper">
              <input type="email" class="form-control" id="floatingInput" name="educator_student_login_email" placeholder="Email" required />
			  <label for="floatingInput">Email</label>
            </div>
           <?php }?>
          
           <div class="form-floating login-step-forms-input-wrapper">
            <input type="password" class="form-control" id="floatingInput" name="educator_student_login_password" placeholder="Password" required />
            <?php
            if ($_GET['tab'] == 'login_educator') : ?>
              <a href="#" onclick="location='<?php echo CURRENT_URL; ?>/forget-password'" class="forgot-text">FORGOT?</a>
            <?php
            endif; ?>
			    <label for="floatingInput">Password</label>
			
          </div>
          <?php
            if(isset($_GET['tab']) && ($_GET['tab'] == 'login_educator' || $_GET['tab'] == 'login_student')) :
             ?>
          <div class="agree-tick">
          <p>By logging in, you agree to our <a style="color: #4462ad;" href="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/pdf-files/Terms-of-Use.pdf';?>">Terms of Service</a>, <a style="color: #4462ad;" href="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/pdf-files/Privacy-Policy.pdf';?>">Privacy Policy</a> and <a style="color: #4462ad;" href="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/pdf-files/Direct-Notice.pdf';?>">Direct Notice</a>.</p>
          </div>
          <?php endif; ?>
          <div class="login-step-forms-input-wrapper-btn">
            <input id="funmath_portal_login_submit" type="submit" value="Login" />
          </div>
        </form>
        <?php
        if ($_GET['tab'] == 'login_educator') : ?>
          <div class="login-step-from-create-account mb-3">
            <div class="cus-dont">
              <p>Don’t have an account? <a href="#" style="text-decoration: underline;" onclick="location='<?php echo CURRENT_URL; ?>/?tab=signup&user-type=educator'">Sign up</a>.</p>
            </div>
          </div>
          
        
        <?php 
        endif; 
        ?>
        
      </div>


    


    </div>
  </section>
  
        <div class="student-footer-image">
          <a href="<?php echo site_url(); ?>"> <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/img/FERPA.png';?>"> </a>
          <a href="<?php echo site_url(); ?>"> <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/img/COPPA.png';?>"> </a>
        </div>
	    	<div class="return_to_home_btn_btm">
        <a href="<?php echo site_url(); ?>">Return to www.mathandmovementonlinelearning.com</a>
      </div>
<?php
endif; ?>

<?php
/***************  Educator reset password  ****************/
if (isset($_GET['tab']) && $_GET['tab'] == 'reset_password') : ?>
  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2>Reset Password</h2>

      </div>

      <div class="form-login-steps">
	
        <div id="funmath_portal_signup_message"></div>
	
          <?php echo do_shortcode('[ld_reset_password]');?>
          
          <div class="back-to-login-btn"><a href="#" onclick="location='<?php echo CURRENT_URL; ?>/?tab=login_educator'">Back to login</a></div>
	
	  </div>
    </div>
  </section>
  <div class="student-footer-image">
      <a href="<?php echo site_url(); ?>"> <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/img/FERPA.png';?>"> </a>
      <a href="<?php echo site_url(); ?>"> <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/img/COPPA.png';?>"> </a>
    </div>
    <div class="return_to_home_btn_btm">
    <a href="<?php echo site_url(); ?>">Return to www.mathandmovementonlinelearning.com</a>
  </div>
<?php
endif; ?>



<?php
/***************  ACCOUNT EDUCATOR ADD NEW SCHOOL  ****************/
?>
<?php
if (isset($_GET['tab']) && $_GET['tab'] == 'educator-2fa-code') : ?>
<?php
$user_id = $_SESSION['pending_2fa_user'] ?? 0;
$auth_time = (int) get_user_meta($user_id, '_2fa_auth_time', true);
$current_time = time();
?>

  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2>Two-Step Verification</h2>
        <div class="new-school-subheading">Use this two-step verification code to complete your login. 
          <a href="#" id="resend-code-btn">Resend Code</a>
        </div>


        </div>

      </div>
      <div class="form-login-steps">
        <div id="funmath_portal_add_two_code_message"></div>
        <form id="educator-two-step-code-form" class="login-step-from">
          <div class="login-step-forms-input-wrapper">
            <input type="text" name="two_factor_code" placeholder="Verification Code" required/>
          </div>
          <div class="login-step-forms-input-wrapper-btn">
            <input type="submit" name="verify_2fa_btn" value="Submit" />
          </div>
        </form>
        <div class="back-to-school-block">
          <a class="back-to-school-search" href="<?php echo CURRENT_URL; ?>?tab=login_educator">Back to Login</a>
        </div>
      </div>
    </div>
  </section>

<?php
endif; ?>

<?php
if (isset($_GET['tab']) && $_GET['tab'] == 'signup' && $_GET['user-type'] == 'educator') : ?>
  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2>Create Your Educator Account.</h2>
        <a href="#" onclick="location='<?php echo CURRENT_URL; ?>/?tab=login_educator'" class="login-hdng-btn-sm-hd">Already have an account? Log in. &#8594; </a>
      </div>

      <div class="form-login-steps">
        <div id="funmath_portal_signup_message"></div>
        <form id="educator-signup-form" class="login-step-from">
          <div class="login-step-forms-input-wrapper">
            <select name="educator_salutation" id="educator_salutation">
              <option disabled value="" selected>Salutation</option>
              <option value="Mr.">Mr.</option>
              <option value="Mrs.">Mrs.</option>
              <option value="Miss">Miss</option>
              <option value="Ms.">Ms.</option>
              <option value="Mx.">Mx.</option>
              <option value="Dr.">Dr.</option>
              <option value="Tr.">Tr.</option>
            </select>
          </div>
          <div class="login-step-forms-input-wrapper">
            <input type="text" name="first-name" placeholder="First Name" />
          </div>
          <div class="login-step-forms-input-wrapper">
            <input type="text" name="last-name" placeholder="Last Name" />
          </div>
          <div class="login-step-forms-input-wrapper">
            <input type="email" name="educator_email" placeholder="Email" />
          </div>
          <div class="login-step-forms-input-wrapper">
            <input type="password" name="educator_password" placeholder="Password" />
          </div>

          <div class="agree-tick">
          <p>By signing up, you agree to our <a style="color: #4462ad;" href="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/pdf-files/Terms-of-Use.pdf';?>">Terms of Service</a>, <a style="color: #4462ad;" href="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/pdf-files/Privacy-Policy.pdf';?>">Privacy Policy</a> and <a style="color: #4462ad;" href="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/pdf-files/Direct-Notice.pdf';?>">Direct Notice</a>.</p>
          </div>

          <div class="login-step-forms-input-wrapper-btn">
            <input type="submit" value="SIGN UP" />
          </div>
        </form>
      </div>
    </div>
  </section>
  <div class="student-footer-image">
      <a href="<?php echo site_url(); ?>"> <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/img/FERPA.png';?>"> </a>
      <a href="<?php echo site_url(); ?>"> <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/img/COPPA.png';?>"> </a>
    </div>
    <div class="return_to_home_btn_btm">
    <a href="<?php echo site_url(); ?>">Return to www.mathandmovementonlinelearning.com</a>
  </div>
<?php
endif; ?>


<?php
/***************  Account Educator Select School  ****************/
?>
<?php
if (!isset($_GET['tab']) && is_user_logged_in() && $user_is_educator && !$educator_has_school && !$educator_has_class) :
?>
  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2>Congrats, you’re in!</br>Let’s get a few more details.</h2>
        <p class="login-hdng-btn-sm-hd login-hdng-btn-sm-hd-find">Find Your School</p>
      </div>

      <div class="form-login-steps">
        <div id="funmath_portal_school_setup_message"></div>
        <form class="login-step-from serrch-school-form">
          <div class="login-step-forms-input-wrapper">
            <input type="text" id="educator-search-school" name="educator-search-school" placeholder="Search by School Name or Address" />
          </div>

          <div class="serch-drop-cnt-div">
            <div class="serch-drop-cntwr-main" id="search-results"></div>
            <div class="agree-tick serch-drop-cnt-div-wrpr">
              <a id="dont_have_school" href="#">I don't teach in a school.</a>
              <a href="<?php echo CURRENT_URL.'/?tab=add-new-school'; ?>">Can't find your school? Add it now.</a>
            </div>
            <div class="back-to-school-block mt-5">
                <button class="skip-more-school" id="skip_more_school">SKIP <i class="fa fa-arrow-right-long"></i></button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </section>
<?php
endif; ?>



<?php
/***************  ACCOUNT EDUCATOR ADD NEW SCHOOL  ****************/
?>
<?php
if (isset($_GET['tab']) && $_GET['tab'] == 'add-new-school' && is_user_logged_in() && $user_is_educator && !$educator_has_school && !$educator_has_class && !$educator_has_material && !$educator_add_material_skipped && !$educator_has_students && !$educator_added_students_skiped) : ?>
  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2>Add Your School</h2>
        <div class="new-school-subheading">Enter your school details below to add it to our education community!</div>
      </div>
      <div class="form-login-steps">
        <div id="funmath_portal_add_new_school_message"></div>
        <form id="educator-add-new-school-form" class="login-step-from">
          <div class="login-step-forms-input-wrapper">
            <input type="text" name="school-name" placeholder="School Name" />
          </div>
          <div class="login-step-forms-input-wrapper">
            <input type="text" name="school-address" placeholder="Address" />
          </div>
          <div class="login-step-forms-input-wrapper">
            <input type="text" name="school-city" placeholder="City" />
          </div>
          <div class="login-step-forms-input-wrapper">
            <input type="text" name="school-state" placeholder="State or Province" />
          </div>
          <div class="login-step-forms-input-wrapper">
            <select name="school-country" id="school-country">
              <option disabled value="" selected="selected">Country</option>
              <option value="usa">USA</option>
              <option value="canada">Canada</option>
            </select>
          </div>
          <div class="login-step-forms-input-wrapper-btn">
            <input type="submit" name="add-new-school" value="ADD SCHOOL" />
          </div>
        </form>
        <div class="back-to-school-block">
          <a class="back-to-school-search" href="<?php echo CURRENT_URL; ?>">Back to school search</a>
        </div>
      </div>
    </div>
  </section>
<?php
endif; ?>




<?php
/***************  Account Educator Select Class  ****************/
?>
<?php
if (is_user_logged_in() && $user_is_educator && $educator_has_school && !$educator_has_class && !$educator_has_material && !$educator_add_material_skipped && !$educator_has_students && !$educator_added_students_skiped) : ?>
  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2>Time to create your<br />first classroom!</h2>
      </div>

      <div class="form-login-steps">
        <div id="funmath_portal_select_class_grade_msg"></div>
        <form id="select_educator_class_grade" class="login-step-from">
          <div class="login-step-forms-input-wrapper">
            <input type="text" name="educator-class-name" placeholder="Class Name" />
          </div>
          <div class="login-step-forms-input-wrapper">
            <?php
            global $wpdb;
            $query = "SELECT * FROM {$wpdb->prefix}grades_shown";
            $results = $wpdb->get_results($query); ?>
            <select name="educator_grade_select" id="educator_grade_select">
              <option disabled selected="selected" value="">Grade</option>
              <?php
              foreach ($results as $row) {
                echo '<option value="' . esc_attr($row->id) . '">' . ucwords(esc_html($row->grade_name)) . '</option>';

              } ?>
            </select>
          </div>

          <div class="login-step-forms-input-wrapper-btn">
            <input type="submit" name="submit_educator_class" value="CREATE CLASS" />
          </div>
        </form>
      </div>
    </div>
  </section>
<?php
endif; ?>

<?php
/***************  Account Educator Select Material  ****************/
?>
<?php
if (is_user_logged_in() && $user_is_educator && $educator_has_school && $educator_has_class && !$educator_has_material  && !$educator_add_material_skipped && !$educator_has_students && !$educator_added_students_skiped) :

  $educator_class_id = get_user_meta(get_current_user_id(), 'educator_classes', true);
  $educator_class_data = get_term($educator_class_id); 
  $sub_terms = get_term_children($educator_class_data->term_id,$educator_class_data->taxonomy);
  $class_grade = get_term( $sub_terms[0], $educator_class_data->taxonomy)->name;

  $args = array(
    'post_type' => 'sfwd-courses', 
    'posts_per_page' => -1,
    'tax_query' => array(
        array(
            'taxonomy' => 'ld_course_category',
            'field' => 'slug',
            'terms' => 'teacher_course'
        ),
    ),
    'meta_query' => array(
        array(
            'key' => 'custom_course_grade_level', 
            'value' => $class_grade,
            'compare' => '=',
        ),
    ),
  );

  $query = new WP_Query($args);
  ?>
  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2>Let's add your</br>Math & Movement materials!</h2>
      </div>

      <div class="form-login-steps">
        <div id="funmath_portal_school_setup_message"></div>
        <?php 
        if ($query->have_posts()) { ?>
          <form class="login-step-from add-material-form" id="educator-add-material-form">
            <div class="login-step-forms-input-wrapper add-material">
              <div class="educator-add-material-field">
                <div class="selected-educator-map"></div>
                <input type="text" id="educator-add-material" name="educator-add-material" placeholder="Search by Material Name" />
              </div>
              <ul>
                <?php
                $results = array();
                  $last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
                  while ($query->have_posts()) {
                    $query->the_post();
                    $mat_name = get_field( "mat_name", get_the_ID());
                    $student_courses_id = get_post_meta(get_the_ID(), 'duplicate_course_for_teacher', true);

                    echo '<li data-course-id="' . get_the_ID() . '" data-student-course-id ="' . $student_courses_id . '" data-class-id="'. $last_selected_class_id .'">' . $mat_name . '</li>';
                  }
              ?>
              </ul>
            </div>
            <div class="login-step-forms-input-wrapper-btn">
              <input type="submit" name="add-new-materials" value="DONE ADDING MATERIALS" />
            </div>
          </form>
        <?php 
        } ?>
        <div class="back-to-school-block mt-5">
          <p><?php echo $query->have_posts() ? 'I\'m not ready to add my materials.' : 'No courses found for your grade level. We are creating new courses currently. Please skip to the next step!';?></p>
          <button class="skip-add-material">SKIP <i class="fa fa-arrow-right-long"></i></button>
        </div>
      </div>
    </div>
  </section>

<?php endif; ?>


<?php
/***************  Account Educator ADD STUDENT  ****************/
?>
<?php
if (!isset($_GET['tab']) && is_user_logged_in() && $user_is_educator && $educator_has_class && ($educator_has_material || $educator_add_material_skipped) && !$educator_has_students && !$educator_added_students_skiped ) : ?>

  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2>Add your students.</h2>
      </div>

      <div class="login-step-forms-input-wrapper-btn">
        <button onclick="location='<?php echo CURRENT_URL; ?>/?tab=add-students-manually'" class="custom_login_btn">ADD STUDENTS MANUALLY
          <button onclick="location='<?php echo CURRENT_URL; ?>/?tab=bulk-import-students'" class="custom_login_btn">BULK IMPORT WITH CSV FILE
          </button>
      </div>

      <div class="back-to-school-block">
        <a id="skipped_student" class="back-to-school-search" href="#">I'm not ready to add my students.</a>
      </div>

    </div>
  </section>

<?php endif; ?>


<?php
if (isset($_GET['tab']) && $_GET['tab'] == 'add-students-manually' && is_user_logged_in() && $user_is_educator && $educator_has_class && ($educator_has_material || $educator_add_material_skipped) && !$educator_added_students_skiped) : ?>

  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2>Add your students.</h2>
      </div>

      <div class="form-login-steps">
        <div id="funmath_educator_new_student_setup_message"></div>
		<div class="student_manualform-con">
        <form id="educator_keep_adding_student_manualform" class="login-step-from">
          <div class="login-step-forms-input-wrapper">
            <input type="text" name="educator_keep_student_login_firstname" placeholder="First Name" required />
            <input type="text" name="educator_keep_student_login_lastname" placeholder="Last Name" required />
          </div>
          <div class="login-step-forms-input-wrapper">
            <input type="text" name="educator_keep_student_username" id="educator_keep_student_username" placeholder="User Name" required />
            <input type="password" name="educator_keep_student_password" placeholder="Password" required />
            <input type="hidden" name="educator_keep_student_class" value="<?php echo $educator_has_class; ?>">
          </div>
          <div class="parent-student-name"> 
            <?php
              foreach($studentKeysArray as $key){
                  echo '<span class="student-name-child">'.get_userdata($key)->display_name.'<span style="cursor:pointer" class="remove_the_section" data-info="'.$key.'"><i class="fa fa-times"></i></span></span>';
              } ?>
          </div>

          <div class="login-step-forms-input-wrapper-btn" 
		  
		  
		  <?php if(count($studentKeysArray) <= 0){ echo 'style="justify-content:center !important;min-width:unset !important;"'; } ?>>
            <input type="submit" value="Save + Add Next Student" name="educator_keep_create_new_student" id="educator_keep_save_new_student" />
          </div>
        </form>
        <!-- "go_back_to_educator_dashboard" input outside the form -->
        <div class="already_added_students"></div>
        <?php
        if(count($studentKeysArray) > 0):
          echo '<div class="login-step-forms-input-wrapper-btn skipped_add_new_syudent">
            <input type="submit" value="Done! Take me to my dashboard." name="go_back_to_educator_dashboard">
          </div>'; 
        endif; ?>
		</div>
      </div>
    </div>
  </section>


<?php endif; ?>


<?php
/***************  Account Educator ADD STUDENTS BULK IMPORT ****************/
?>
<?php
if (isset($_GET['tab']) && $_GET['tab'] == 'bulk-import-students' && is_user_logged_in() && $user_is_educator && $educator_has_class && ($educator_has_material || $educator_add_material_skipped) && !$educator_has_students && !$educator_added_students_skiped && count($studentKeysArray) <= 0) : ?>

  <section class="custom_login_inner_section educator-settings">
    <div class="custom_login_container">
      <div class="custom_login_heading">
        <h2>Add your students.</h2>
      </div>

      <div class="form-login-steps">
        <div id="funmath_portal_school_setup_message"></div>
        <form id="educator_import_student_bulkform" class="login-step-from">

          <div class="process-fields">
            <div class="process-fields-steps">
              <div class="check-boxes">
                <i class="fa fa-circle-thin" aria-hidden="true"></i>
                <i class="fa fa-check-circle" aria-hidden="true"></i>
              </div>
              <span id="upload_file_breadcrumb" >Upload File</span>
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-right" viewBox="0 0 16 16">
                <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"></path>
              </svg>
            </div>
            <div class="process-fields-steps">
              <div class="check-boxes">
                <i class="fa fa-circle-thin" aria-hidden="true"></i>
                <i class="fa fa-check-circle" aria-hidden="true"></i>
              </div>
              <span id="preview_breadcrumb">Preview</span>
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-right" viewBox="0 0 16 16">
                <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"></path>
              </svg>
            </div>
            <div class="process-fields-steps">
              <div class="check-boxes">
                <i class="fa fa-circle-thin" aria-hidden="true"></i>
                <i class="fa fa-check-circle" aria-hidden="true"></i>
              </div>
              <span id="import_breadcrumb">Import</span>
            </div>
          </div>

          <div id="upload_file_container" class="process-step-brows">
            <label>
              <input type="file" id="browse_file" hidden />
              <div class="btn-up">Browse files</div>
            </label>
            <input disabled type="search" name="" id="file__name_display" placeholder="">
          </div>

          <div id="table-container"></div>

          <div class="upload-btn" id="upload_input_div" >

            <div class="sample-file">
                <a class="sample-file" 
                   href="<?php echo MATHANDMOVEMENT_DIR_PATH; ?>assets/sample-files/Sample.csv" 
                   download="Sample.csv">
                   SAMPLE FILE
                </a>
            </div>

            <input type="submit" class="upload_input" hidden /><button>UPLOAD</button>
            </div> 

          <div class="upload-btn navigation-container" style="display: none;">
            <button class="next_btn" id="next_btn">Next</button>
            <button class="import_btn" id="import_btn" style="display:none;">Import</button>
          </div>

          <div class="success-btn success-container" style="display: none;">
            <div class="container-inner" id="file_imported_success_msg">
                <i class="fa fa-circle-check"></i>
                <span>File imported successfully!</span>
            </div>
            <div class="container-inner" id="duplicate_username_msg" style="display: none;">
            <span>We found some duplicate usernames. Here are the new usernames we created for those students. Please check the list below for the updated usernames and update your records accordingly.</span>
            </div>
            <div id="existing-users-list" class="custom-exiting-username" style="display: none;">
            </div>
           
            <!-- <input type="submit" value="Take Me To My Dashboard" name="go_back_to_educator_dashboard"> -->
            <button onclick="window.location.href='<?php echo CURRENT_URL;?>'" class="dashboard-btn" id="dashboard-btn">Take me to my dashboard.</button>
          </div>

        </form>
      </div>
    </div>
  </section>

<?php endif; ?>
</div>




<script>
  jQuery(document).ready(function($) {

    /**************************************LOGIN FORM JS***********************************************/
    jQuery('#educator_student_loginform').submit((e) => {
      e.preventDefault();
      jQuery('.loader_div').show();

      let formData = new FormData(jQuery('#educator_student_loginform')[0]);
      formData.append('action', 'form_educator_student_custom_login');

      jQuery.ajax({
        type: "POST",
        url: mathandmovementAjaxScript.ajax_url,
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
          jQuery('.loader_div').hide();
          let data = JSON.parse(response);

          if (data.status == 'success') {
            let success_msg = '<div class="alert alert-success my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_portal_login_message').html(success_msg);
            if (data.role == 'educator') {
              location.replace("<?php echo CURRENT_URL.'?tab=educator-2fa-code'; ?>");
            }else if(data.role == 'student'){
              location.replace("<?php echo CURRENT_URL; ?>");
            }
             else {
              location.replace("<?php echo site_url(); ?>");
            }
           } else if (data.status === '2fa_required') {
          location.replace("<?php echo CURRENT_URL.'?tab=educator-2fa-code'; ?>");

          } else {
            let error_msg = '<div class="alert alert-danger my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_portal_login_message').html(error_msg);
          }
        }
      });
    });

  // jQuery('#educator_student_loginform').submit((e) => {
  //   e.preventDefault();
  //   jQuery('.loader_div').show();

  //   let formData = new FormData(jQuery('#educator_student_loginform')[0]);
  //   formData.append('action', 'form_educator_student_custom_login');

  //   jQuery.ajax({
  //     type: "POST",
  //     url: mathandmovementAjaxScript.ajax_url,
  //     data: formData,
  //     processData: false,
  //     contentType: false,
  //     success: function(response) {
  //       jQuery('.loader_div').hide();
  //       let data = JSON.parse(response);

  //       if (data.status == 'success') {
  //         let success_msg = '<div class="alert alert-success my-3 text-center" role="alert">' + data.message + '</div>';
  //         jQuery('#funmath_portal_login_message').html(success_msg);

  //         if (data.role == 'educator') {
  //           location.replace("<//?php echo CURRENT_URL; ?>");
  //         } else if (data.role == 'student') {
  //           location.replace("<//?php echo CURRENT_URL; ?>");
  //         } else {
  //           location.replace("<//?php echo site_url(); ?>");
  //         }
  //       } else {
  //         let error_msg = '<div class="alert alert-danger my-3 text-center" role="alert">' + data.message + '</div>';
  //         jQuery('#funmath_portal_login_message').html(error_msg);
  //       }
  //     }
  //   });
  // });


    /**************************************EDUCATOR SIGNUP FORM JS***********************************************/
    jQuery('#educator-signup-form').submit((e) => {
      e.preventDefault();
      jQuery('.loader_div').show();

      let formData = new FormData(jQuery('#educator-signup-form')[0]);
      formData.append('action', 'educator_signup_form');

      jQuery.ajax({
        type: "POST",
        url: mathandmovementAjaxScript.ajax_url,
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
          let data = JSON.parse(response);
          jQuery('.loader_div').hide();

          if (data.status == 'success') {
            let success_msg = '<div class="alert alert-success my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_portal_signup_message').html(success_msg);
            location.replace("<?php echo CURRENT_URL.'?tab=login_educator'; ?>");
          } else {
            let error_msg = '<div class="alert alert-danger my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_portal_signup_message').html(error_msg);
          }
        }
      });
    });

    /**************************************EDUCATOR SHOW SCHOOLS JS***********************************************/
    const searchInput = jQuery('#educator-search-school');
    const searchResults = jQuery('#search-results');

    const preloadedSearchResults = window.preloadedSearchResults || [];

    searchInput.on('keyup', function() {
      const searchText = searchInput.val().trim();

      if (searchText.length) {
        displaySearchResults(searchText);
      }
    });

    function displaySearchResults(searchText) {
      searchResults.empty();

      const matchingResults = preloadedSearchResults.filter(result => {
        return result.school_name.toLowerCase().includes(searchText.toLowerCase()) ||
          result.school_address.toLowerCase().includes(searchText.toLowerCase());
      });

      if (matchingResults.length > 0) {
        let resultHtml = '<h6>Suggested Schools</h6>';
        let count = 1;
        for (const result of matchingResults) {
          resultHtml += `<a href="#" data-id= '${result.id}' data-name= '${result.school_name}' class="serch-drop-cntwr-main-resut-row searched-suggestion-school">
                    <div class="serch-drop-cntwr-main-resut-row-cnt">
                        <h5>${result.school_name}</h5>
                        <p class="date-settm">${result.teachers_count} Math & Movement Teachers</p>
                    </div>
                    ${result.school_address}
                </a>`;
          count++;
          if (count >= 5) {
            break;
          }
        };
        searchResults.append(resultHtml);
      } else {
        searchResults.html('<h5 class="not-found-schools" >No schools found</h5>');
      }
    }


    /**************************************ASSIGN SCHOOL TO THE EDUCATOR FUNCITON ***********************************************/
    function assignSchoolToEducator(schoolId, isSkipMore = false) {
      jQuery('.loader_div').show();
      jQuery.ajax({
        type: "POST",
        url: mathandmovementAjaxScript.ajax_url,
        data: {
          'action': 'assign_school_to_educator',
          'current-user-id': <?php echo get_current_user_id(); ?>,
          'school-id': schoolId,
        },
        success: function(response) {
          let data = JSON.parse(response);
          if (data.status == 'success') {
           if (!isSkipMore) {
            let success_msg = '<div class="alert alert-success my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_portal_school_setup_message').html(success_msg);
           }
            location.replace("<?php echo CURRENT_URL; ?>");
          } else {
            let error_msg = '<div class="alert alert-danger my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_portal_school_setup_message').html(error_msg);
          }
          jQuery('.loader_div').hide();
        }
      });
    }
    /**************************************FUNCITON CALL WHEN CLICKS ON SUGGESTION BOX ***********************************************/
    let searchResultsdiv = jQuery('#search-results');
    searchResultsdiv.on('click', '.searched-suggestion-school', function(e) {
      e.preventDefault();
      let school_id = jQuery(this).attr('data-id');
      let school_name = jQuery(this).attr('data-name');
      jQuery("#educator-search-school").val(school_name);
      assignSchoolToEducator(school_id);
    });

    /**************************************FUNCITON CALL WHEN CLICKS ON I DON'T TEACH IN SCHOOL ***********************************************/
    let dontHaveSchoolElement = jQuery('#dont_have_school');
    dontHaveSchoolElement.on('click', function(e) {
      e.preventDefault();
      let schoolId = -1;
      assignSchoolToEducator(schoolId);
    });

    
/**************************************FUNCITON CALL WHEN CLICKS ON SKIP MORE SCHOOL ***********************************************/
    let skipMoreSchool = jQuery('#skip_more_school');
    skipMoreSchool.on('click', function(e) {
      e.preventDefault();
      let schoolId = -1;
      let isSkipMore = true; // Indicate that this is a skip action
      assignSchoolToEducator(schoolId, isSkipMore);
    });

    /**************************************EDUCATOR SET CLASS AND GRADE FORM JS***********************************************/
    jQuery('#select_educator_class_grade').submit((e) => {
      e.preventDefault();
      jQuery('.loader_div').show();

      let formData = new FormData(jQuery('#select_educator_class_grade')[0]);
      formData.append('action', 'save_educator_class_grade');
      formData.append('current-user-id', '<?php echo get_current_user_id(); ?>');
      formData.append('school-id', '<?php echo get_user_meta(get_current_user_id(), 'educator_school', true); ?>');

      jQuery.ajax({
        type: "POST",
        url: mathandmovementAjaxScript.ajax_url,
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
          let data = JSON.parse(response);
          console.log(data);
          jQuery('.loader_div').hide();
          if (data.status == 'success') {
            let success_msg = '<div class="alert alert-success my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_portal_select_class_grade_msg').html(success_msg);
            location.replace("<?php echo CURRENT_URL; ?>");
          } else {
            let error_msg = '<div class="alert alert-danger my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_portal_select_class_grade_msg').html(error_msg);
          }
        }
      });
    });


       /**************************************EDUCATOR TWO STEP  CODE FORM JS***********************************************/
    jQuery('#educator-two-step-code-form').submit((e) => {
      e.preventDefault();

      jQuery('.loader_div').show();

      let formData = new FormData(jQuery('#educator-two-step-code-form')[0]);
      formData.append('action', 'verify_educator_2fa_code');

      jQuery.ajax({
        type: "POST",
        url: mathandmovementAjaxScript.ajax_url,
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
          if (response.success) {
            let success_msg = '<div class="alert alert-success my-3 text-center" role="alert">' + response.data.message + '</div>';
            jQuery('#funmath_portal_add_two_code_message').html(success_msg);
            location.replace("<?php echo CURRENT_URL; ?>");
          } else {
            let error_msg = '<div class="alert alert-danger my-3 text-center" role="alert">' + response.data.message + '</div>';
            jQuery('#funmath_portal_add_two_code_message').html(error_msg);
          }
          jQuery('.loader_div').hide();
        }
      });
    });

    /**************************************EDUCATOR ADD NEW SCHOOL FORM JS***********************************************/
    jQuery('#educator-add-new-school-form').submit((e) => {
      e.preventDefault();

      let formData = new FormData(jQuery('#educator-add-new-school-form')[0]);
      formData.append('action', 'educator_add_new_school');
      formData.append('current-user-id', '<?php echo get_current_user_id(); ?>');

      jQuery.ajax({
        type: "POST",
        url: mathandmovementAjaxScript.ajax_url,
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
          let data = JSON.parse(response);

          if (data.status == 'success') {
            let success_msg = '<div class="alert alert-success my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_portal_add_new_school_message').html(success_msg);
            location.replace("<?php echo CURRENT_URL; ?>");
          } else {
            let error_msg = '<div class="alert alert-danger my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_portal_add_new_school_message').html(error_msg);
          }
        }
      });
    });


    /****************************** ADD MATERIAL JS **************************/
    var selectedItems = [];
    let educator_add_material = document.getElementById('educator-add-material');

    educator_add_material ? educator_add_material.addEventListener('input', filterItems) : '';

    function filterItems(event) {
      var input = event.target.value.toLowerCase();
      var items = document.querySelectorAll(".add-material ul li");
      items.forEach(function (item) {
        if (item.textContent.toLowerCase().indexOf(input) > -1) {
          item.style.display = "";
        } else {
          item.style.display = "none";
        }
      });
    }

    let educator_add_material_find_btn = document.querySelector(".add-material input[type='text']");
    if (educator_add_material_find_btn) {
      educator_add_material_find_btn.addEventListener('click', function () {
        document.querySelector(".add-material ul").style.display = "block";
      });
    }

    let add_educator_material_ul = document.querySelector(".add-material ul");
    if (add_educator_material_ul) {
      add_educator_material_ul.addEventListener('click', function (event) {
        if (event.target.tagName === 'LI') {
          var courseId = event.target.getAttribute('data-course-id');
          var studentcourseId = event.target.getAttribute('data-student-course-id');
          var studentclassId = event.target.getAttribute('data-class-id');
          var selectedItemText = event.target.textContent.trim();
          if (!selectedItems.some(item => item.text === selectedItemText)) {
            selectedItems.push({
              id: courseId,
              text: selectedItemText,
              studentCourseId: studentcourseId,
              studentclassId: studentclassId
            });
            updateSelectedItems();

            // Close the dropdown after selection
            document.querySelector(".add-material ul").style.display = "none";
          }
        }
      });
    }

    function removeSelectedItem(item) {
      selectedItems = selectedItems.filter(function (value) {
        return value !== item;
      });
      updateSelectedItems();
    }

    function updateSelectedItems() {
      var inputField = document.querySelector(".add-material input[type='text']");
      inputField.value = "";
      var selectedMap = document.querySelector(".selected-educator-map");
      selectedMap.innerHTML = ""; // Clear the content

      selectedItems.forEach(function (item) {
        var selectedItem = document.createElement("span");
        selectedItem.className = "selected-item";
        selectedItem.setAttribute("data-value", item.text);
        selectedItem.setAttribute("data-course-id", item.id);
        selectedItem.setAttribute("data-student-course-id", item.studentCourseId);
        selectedItem.setAttribute("data-class-id", item.studentclassId);
        selectedItem.textContent = item.text + " "; // Add a space after each item
        var closeIcon = document.createElement("span");
        closeIcon.className = "close-icon";
        closeIcon.textContent = "x ";
        closeIcon.addEventListener('click', function () {
          removeSelectedItem(item);
        });
        selectedItem.appendChild(closeIcon);
        selectedMap.appendChild(selectedItem); // Append to the selected map

        // Add the 'selected-mat' class and 'selected' attribute to the corresponding li element
        var selectedLi = document.querySelector(".add-material ul li[data-course-id='" + item.id + "']");
        selectedLi.classList.add("selected-mat");
        selectedLi.setAttribute("selected", "selected");
      });
    }

    // Close dropdown if clicked outside
    document.addEventListener('click', function (event) {
      var isClickInside = educator_add_material_find_btn.contains(event.target) || add_educator_material_ul.contains(event.target);
      if (!isClickInside) {
        document.querySelector(".add-material ul").style.display = "none";
      }
    });



    /**************************************EDUCATOR ADD MATERIAL JS***********************************************/
    jQuery('#educator-add-material-form').submit((e) => {
      jQuery('.loader_div').show();
      e.preventDefault();
      var courses = [];
      var self_enroll_courses = [];
var single_class_id = jQuery('.selected-item').first().attr('data-class-id');
console.log("First class ID: ", single_class_id);
      jQuery('.selected-item').each(function() {
        let itemId = jQuery(this).attr('data-course-id');
        let studentcourseId = jQuery(this).attr('data-student-course-id');
        self_enroll_courses.push(itemId);
        courses.push(studentcourseId);

      });
      jQuery.ajax({
        url: mathandmovementAjaxScript.ajax_url,
        type: 'POST',
        data: {
          action: "add_course_toMyTeachingPlan",
          "courses_toAssign": courses,
          "class_ids": single_class_id,
          "self_enroll_courses": self_enroll_courses,
          "course_page_type": 'signup_type'
        },
        success: function(result) {
          var response = JSON.parse(result);
          jQuery('.loader_div').hide();
        location.replace("<?php echo CURRENT_URL; ?>");
        },
        error: function(xhr, status, error) {
          jQuery('.loader_div').hide();
          console.error(xhr.responseText);
        }
      });
    });

    /******************* IF EDUCATOR SKIPPED ADD MATERIAL ************************/
    jQuery(".skip-add-material").click(function() {
      jQuery('.loader_div').show();
      jQuery.ajax({

        url: mathandmovementAjaxScript.ajax_url,
        type: 'POST',
        data: {
          action: "skip_add_material"
        },
        success: function(result) {
          location.replace("<?php echo CURRENT_URL; ?>");
        },
        error: function(xhr, status, error) {
          jQuery('.loader_div').hide();
          console.error(xhr.responseText);
        }
      });

    });


    /*****************************Resend Code for educator login *****************************************/

    jQuery('#resend-code-btn').on('click', function () {
        var $btn = jQuery(this);
        jQuery('.loader_div').show();
       // $btn.prop('disabled', true).text('Resending...');

        jQuery.ajax({
            url: mathandmovementAjaxScript.ajax_url,
            type: 'POST',
            data: {
                action: 'resend_2fa_code'
            },
            success: function(response) {
                $btn.prop('disabled', false).text('Resend Code');
                if (response.success) {
                var success_msg = '<div class="alert alert-success my-3 text-center" role="alert">' + response.data.message + '</div>';
                 jQuery('#funmath_portal_add_two_code_message').html(success_msg);
                } else {
                  var error_msg = '<div class="alert alert-danger my-3 text-center" role="alert">' + response.data.message + '</div>';
                  jQuery('#funmath_portal_add_two_code_message').html(error_msg);
                }

                jQuery('.loader_div').hide();
            },
            error: function() {
                $btn.prop('disabled', false).text('Resend Code');
                alert('AJAX error. Please try again.');
            }
        });
    });


    /************************** CHOSE METHOD TO ADD THE STUDENT ****************************/
    jQuery('#educator-add-students-form input[type="submit"]').click(function() {
      var submitType = jQuery(this).attr('name');
      jQuery('#educator-add-students-form').data('submit-type', submitType);
    });

    jQuery('#educator-add-students-form').submit(function(e) {
      e.preventDefault();

      var submitType = jQuery(this).data('submit-type');
      if (submitType === 'add-students-manually') {
        location.replace("<?php echo CURRENT_URL.'?tab=add-students-manually'; ?>");
      } else if (submitType === 'bulk-import-students') {
        location.replace("<?php echo CURRENT_URL.'?tab=bulk-import-students'; ?>");
      } else {
        console.log('Unknown action');
      }
    });

    jQuery('body').on('click', '.remove_the_section', function() {
      jQuery('.loader_div').show();
      jQuery.ajax({
            url: mathandmovementAjaxScript.ajax_url,
        type: 'POST',
        data: {
          student : jQuery(this).data('info'),
          action: "delete_educator_student"
        },
            success: (response) => {
              window.location.reload();
            },
            error: (xhr, status, error) => {
                console.error(xhr.responseText);
                jQuery('.loader_div').hide();
            }
        });
    });

    jQuery('body').on('click','input[name="go_back_to_educator_dashboard"]', function() {
      jQuery('.loader_div').show();
        jQuery.ajax({
            url: mathandmovementAjaxScript.ajax_url,
        type: 'POST',
        data: {
          action: "educator_move_to_dashboard"
        },
            success: function(response) {
              console.log(response)
              window.location.href = "<?php echo CURRENT_URL; ?>";
            },
            error: function(xhr, status, error) {
                console.error(xhr.responseText);
            }
        });
    });


// List of input IDs to apply validation on
const inputIds = [
  "educator_keep_student_username",
  "educator_student_login_username"
];

// Attach validation to each input field
inputIds.forEach(id => addUsernameValidation(id));



    /************************ TO CREATE THE STUDENT MANUALLY STEP 2*******************************/
    jQuery('#educator_keep_adding_student_manualform').submit((e) => {
      jQuery('.loader_div').show();
      e.preventDefault();

      let formData = new FormData(jQuery('#educator_keep_adding_student_manualform')[0]);
      formData.append('action', 'educator_add_student');

      jQuery.ajax({
        type: "POST",
        url: mathandmovementAjaxScript.ajax_url,
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
          jQuery('.loader_div').hide();
          let data = JSON.parse(response);
          console.log(data);
          var student_name = data.data.first_name + ' ' + data.data.last_name;
          if (data.status == 'success') {
            window.location.reload();
          } else {
            let error_msg = '<div class="alert alert-danger my-3 text-center" role="alert">' + data.message + '</div>';
            jQuery('#funmath_educator_new_student_setup_message').html(error_msg);
          }
        }
      });
    });

    $('#browse_file').change(function(){
      var fileName = $(this).val().split('\\').pop();
      $('#file__name_display').attr("placeholder", fileName);
    });

    let csvData;

    $('#educator_import_student_bulkform').submit((e) => {
        e.preventDefault();
        var loader = $('.loader_div');
        var uploaded_file_element = $("#browse_file");
        var file__upload_name;

        if (uploaded_file_element) {
            var file = uploaded_file_element[0].files[0];
            file__upload_name = file.name;
        }

        loader.show();

        let formData = new FormData();
        formData.append('file', uploaded_file_element[0].files[0]);
        formData.append('action', 'ajax_processing_form_data');

        jQuery.ajax({
            type: "POST",
            url: mathandmovementAjaxScript.ajax_url,
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                try {
                    let data = JSON.parse(response);

                    if (data.success === true) { 
                        csvData = data.csvData;
                        $('#upload_file_breadcrumb').css('color', '#5ecc98');
                        $('#upload_file_breadcrumb').prev().find('i').removeClass('fa-circle-thin').addClass('fa-circle-check').css('color', '#5ecc98');
                        $('.process-step-brows label').css('background-color', '#5ecc98');
                        $('.process-step-brows label .btn-up').text('Uploaded!');
                        $('#upload_input_div').hide();
                        $('.navigation-container').show();
                    }
                } catch (error) {
                    console.error('Error parsing JSON:', error);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('Request failed:', textStatus, errorThrown);
            },
            complete: function() {
                loader.hide();
            }
        });
    });

    function processCSVData(csvData) {
        const rows = csvData.split('\n');
        const headers = rows[0].split(',');
        rows.shift();

        const nonEmptyRows = rows.filter(row => row.trim() !== '');
        let students = nonEmptyRows.map(row => {
            let [firstName, lastName, username, password] = row.split(',');
            return { firstName, lastName, username, password };
        });

        return students;
    }

    $('#next_btn').on('click', function(e) {
      e.preventDefault();
        let students = processCSVData(csvData);

        $('#preview_breadcrumb').css('color', '#5ecc98');
        $('#preview_breadcrumb').prev().find('i').removeClass('fa-circle-thin').addClass('fa-circle-check').css('color', '#5ecc98');
        let table = '<div class="table-container"><table class="content-table">';
        table += '<thead><tr><th>Student Name</th></tr></thead><tbody>';
        students.forEach(student => {
            table += `<tr><td>${student.firstName} ${student.lastName}</td></tr>`;
        });
        table += '</tbody></table></div>';

        $('#upload_file_container').replaceWith(table);

        $('#next_btn').hide();
        $('#import_btn').show();
    });

    $('#import_btn').on('click', function(e) {
      e.preventDefault();
      jQuery('.loader_div').show();
        let students = processCSVData(csvData);
        let usersData = [];

        students.forEach(student => {
            let userData = {
                user_login: student.username,
                first_name: student.firstName,
                last_name: student.lastName,
                user_pass: student.password,
                role: 'student'
            };
            usersData.push(userData);
        });

        jQuery.ajax({
            type: 'POST',
            dataType: 'json',
            url: mathandmovementAjaxScript.ajax_url,
            data: {
                action: 'register_users_ajax',
                users_data: JSON.stringify(usersData)
            },
            success: function(response) {
                console.log('Users registered successfully:', response);
                $('#import_breadcrumb').css('color', '#5ecc98');
                jQuery('.loader_div').hide();

                if (response.data.renamed_users && response.data.renamed_users.length > 0) {
                    let tableHtml = `
                          <div class="table-container w-100 ty-scroll">
                              <table class="content-table">
                                  <thead>
                                      <tr>
                                          <th>Duplicate Usernames</th>
                                          <th>New Usernames</th>
                                      </tr>
                                  </thead>
                                  <tbody>
                        `;

                        response.data.renamed_users.forEach(user => {
                          tableHtml += `
                              <tr>
                                  <td>${user.original}</td>
                                  <td>${user.new}</td>
                              </tr>
                          `;
                        });

                        tableHtml += `
                                  </tbody>
                              </table>
                          </div>
                        `;

                        // Display in the appropriate div
                        jQuery('#existing-users-list').html(tableHtml).show();


                    jQuery('#dashboard-btn').html("I'VE UPDATED MY RECORDS.</br>TAKE ME TO DASHBOARD.");


                    jQuery('#file_imported_success_msg').css('display', 'none');
                    jQuery('#duplicate_username_msg').css('display', 'block');
                    
                    
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('User registration failed:', textStatus, errorThrown);
                jQuery('.loader_div').hide();
            }
        });
        $('#import_breadcrumb').prev().find('i').removeClass('fa-circle-thin').addClass('fa-circle-check').css('color', '#5ecc98');
        jQuery('.success-container').css({display:'block'});
        jQuery('.table-container').css({display:'none'});
        jQuery('.navigation-container').css({display:'none'});
    });

    $('#skipped_student').on('click', function(e) {
      e.preventDefault();
      jQuery('.loader_div').show();
      jQuery.ajax({
          type: 'POST',
          url: mathandmovementAjaxScript.ajax_url,
          data: {
              action: 'skip_add_students',
          },
          success: function(response) {
            window.location.href = "<?php echo CURRENT_URL; ?>";
          },
          error: function(jqXHR, textStatus, errorThrown) {
              console.error(textStatus, errorThrown);
              jQuery('.loader_div').hide();
          }
      });
  });

});

</script>

<style>
  .table-container{
    margin: 0 auto;
    width: 70%;
  }
  .content-table {
    /*height: 300px;*/
  border-collapse: collapse;
  margin: 25px 0;
  font-size: 0.9em;
  overflow: scroll;
  box-shadow: 0 0 20px rgba(0, 0, 0, 0.15);
}

.content-table th{
  padding: 12px 15px;
}

.content-table tbody tr td {
  padding: 12px 15px;
  background-color: white !important;
}

.content-table tbody tr {
  border-bottom: 1px solid #000000;
}

.success-container{
  text-align: center;
}
.success-container button{
  background-color: #f26c6c;
    color: #fff;
    border: unset;
    padding: 10px 60px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 8px;
}
.container-inner{
  display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    margin: 3rem 3rem;
    padding: 3rem;
    gap: 1rem;
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.15);
}
.container-inner i{
  font-size: 3rem;
    color: #5ecc98;
}
html,body{height:100%;}
  </style>