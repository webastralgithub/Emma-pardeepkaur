<div class="account_page_custom">
    <div class="parent_div">
        <!--------- dashboard sidebar nav ------------>
        <?php 
        require_once 'myaccount_sidebar_nav.php';?>
        
        <?php 
        if(!isset($_GET['tab']) || $_GET['tab'] == 'home'): ?>
            <!--------- dashboard tab content ------------>
            <?php
            require_once 'myaccount_educator_dashboard_tab_content.php';?>
        <?php
        endif; ?> 
        
        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'allclassrooms' && !isset($_GET['class_id'])): ?>
            <!--------- classroom tab content ------------>
            <?php 
            require_once 'myaccount_educator_classroom_tab_content.php';?>
        <?php
        endif; ?> 
        
        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'allclassrooms' && isset($_GET['class_id'])  && $_GET['class_id'] != ''): ?>
            <!----- Single Classroom Tab content -------->
            <?php 
            require_once 'myaccount_educator_single_classroom_tab_content.php';?>
        <?php
        endif; ?>
                
        
        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'students' && !isset($_GET['student_id']) && !isset($_GET['subtab'])): ?>
            <!--------- students tab content ------------>
            <?php 
            require_once 'myaccount_educator_student_tab_content.php';?>
        <?php
        endif; ?> 

        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'students' && isset($_GET['student_id']) && !isset($_GET['subtab'])): ?>
            <!--------- SINGLE students screen content ------------>
            <?php 
            require_once 'myaccount_educator_student_single_screen_content.php';?>
        <?php
        endif; ?> 

        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'students' && isset($_GET['subtab']) && $_GET['subtab'] == 'archieved-students'): ?>
            <!--------- ARCHIEVE Student screen content -------------->
            <?php 
            require_once 'myaccount_educator_archieved_student_data.php';?> 
        <?php
        endif; ?>


        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'archieved-classes'): ?>
            <!--------- ARCHIEVE Student screen content -------------->
            <?php 
            require_once 'myaccount_educator_archieved_class_data.php';?> 
        <?php
        endif; ?>

        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'messages'): ?>
            <!--------- All messages tab content ------------>
            <?php
            require_once 'myaccount_educator_all_messages.php';?>
        <?php
        endif; ?> 

        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'my_teaching_plan' && !isset($_GET['subtab'])): ?>
            <!--------- my teaching plan tab content ------------>
            <?php 
            require_once 'myaccount_educator_assessment_tab_content.php';?> 
        <?php
        endif; ?> 
        
        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'my_teaching_plan' && isset($_GET['subtab']) && $_GET['subtab'] == 'assessments'): ?>
            <!--------- Assessment tab content -------------->
            <?php 
            require_once 'myaccount_educator_all_assessment_data.php';?> 
        <?php
        endif; ?>    
        
        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'my_teaching_plan' && isset($_GET['subtab']) && $_GET['subtab'] == 'courses'): ?>
            <!--------- Courses tab content -------------->
            <?php 
            require_once 'myaccount_educator_courses_tab_content.php';?> 
        <?php
        endif; ?>  
        
        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'progress'): ?>
            <!--------- progress_reports tab content ------------>
            <?php 
            require_once 'myaccount_educator_progress_report_tab_content.php';?>
        <?php
        endif; ?> 

        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'question_of_the_day'): ?>
            <!--------- progress_reports tab content ------------>
            <?php 
            require_once 'myaccount_educator_question_of_the_day_tab_content.php';?>
        <?php
        endif; ?> 

        <?php 
        if(isset($_GET['tab']) && ($_GET['tab'] == 'my_account' || $_GET['tab'] == 'account')): ?>
            <!--------- my_account tab content ------------>
            <div id="my_account" class="tabcontent">
                <?php 
                require_once 'myaccount_educator_edit_profile_tab_content.php'; ?>
            </div>
        <?php
        endif; ?> 

        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'refer'): ?>
            <!--------- refer_a_teacher tab content ------------>
            <div id="refer_a_teacher" class="tabcontent">
                <?php 
                require_once 'myaccount_educator_refer_tab_content.php';?>
            </div>
        <?php
        endif; ?> 

        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'help'): ?>
            <!--------- help tab content ------------>
            <?php 
            require_once 'myaccount_educator_help_tab_content.php';?> 
        <?php
        endif; ?>
        
        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'find-courses'): ?>
            <!--------- find activities tab content ------------> 
            <?php 
            require_once 'myaccount_educator_find_courses_tab_content.php';?> 
        <?php
        endif; ?> 

        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'resources'): ?>
            <!--------- resources tab content ------------> 
            <?php 
            require_once 'myaccount_educator_resources_tab_content.php';?> 
        <?php
        endif; ?>

        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'traning'): ?>
            <!--------- online traning tab content ------------> 
            <?php 
            require_once 'myaccount_educator_traning_tab_content.php';?> 
        <?php
        endif; ?>

        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'all-assessments-results'): ?>
            <!--------- All Assessments Results------------> 
            <?php 
            require_once 'myaccount-educator-all-assessment-results.php';?> 
        <?php
        endif; ?>
        
    </div>
</div>