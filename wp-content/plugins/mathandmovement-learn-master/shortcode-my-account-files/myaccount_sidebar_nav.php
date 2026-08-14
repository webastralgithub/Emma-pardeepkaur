<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasNavbar2" aria-labelledby="offcanvasNavbar2Label">
<div class="side_bar flex-shrink-0">
    <div class="top_links">
        <ul class="links">
            <li><span class="tablinks <?php if(!isset($_GET['tab']) || $_GET['tab']== 'home') echo 'active';?>"  onclick="location='<?php echo CURRENT_URL; ?>'"><svg id="space_dashboard_black_24dp" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
  <rect id="Rectangle_448" data-name="Rectangle 448" width="24" height="24" fill="none"/>
  <path id="Path_9215" data-name="Path 9215" d="M19,3H5A2.006,2.006,0,0,0,3,5V19a2.006,2.006,0,0,0,2,2H19a2.006,2.006,0,0,0,2-2V5A2.006,2.006,0,0,0,19,3ZM5,19V5h6V19Zm14,0H13V12h6Zm0-9H13V5h6Z"/>
</svg> <span>Dashboard</span></span></li>
            <li><span class="tablinks <?php if(isset($_GET['tab']) && $_GET['tab']== 'question_of_the_day') echo 'active';?>" onclick="location='<?php echo CURRENT_URL; ?>?tab=question_of_the_day'"> <svg width="24" height="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
<path d="M3.99298 1.00177V1.99767H0.996304C0.443934 1.99987 -0.00209186 2.44922 1.71126e-05 3.00138V18.9943C-0.00318415 19.5472 0.443167 19.9978 0.996304 20H18.9959C19.5521 20.0021 20.0032 19.5503 20 18.9943V3.00138C20.0021 2.44617 19.5513 1.99555 18.9959 1.99767H15.9992V1.00177C15.9818 -0.341532 13.9826 -0.326293 13.9969 1.00177V1.99767H5.99337V1.00177C5.99543 -0.334876 3.99543 -0.332937 3.99298 1.00177ZM2.0004 3.99727H3.99298V5.00294C3.99298 6.34082 5.99337 6.32182 5.99337 5.00294V3.99727H13.9969V5.00294C13.9969 6.35279 15.9992 6.32097 15.9992 5.00294V3.99727H17.9996V7.00254H2.0004V3.99727ZM2.0004 8.99434H17.9996V17.9984H2.0004V8.99434Z" />
</svg>
 <span>Question of the Day</span></span></li>
            <li><span class="tablinks <?php if(isset($_GET['tab']) && $_GET['tab']== 'allclassrooms') echo 'active';?>" onclick="location='<?php echo CURRENT_URL; ?>?tab=allclassrooms'" id="classroomTab"><svg id="edit_black_24dp" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
  <path id="Path_9216" data-name="Path 9216" d="M0,0H24V24H0Z" fill="none"/>
  <path id="Path_9217" data-name="Path 9217" d="M14.06,9.02l.92.92L5.92,19H5v-.92l9.06-9.06M17.66,3a1,1,0,0,0-.7.29L15.13,5.12l3.75,3.75,1.83-1.83a1,1,0,0,0,0-1.41L18.37,3.29A.982.982,0,0,0,17.66,3Zm-3.6,3.19L3,17.25V21H6.75L17.81,9.94,14.06,6.19Z"/>
</svg> <span>Classrooms</span></span></li>
            <li><span class="tablinks <?php if(isset($_GET['tab']) && $_GET['tab']== 'students') echo 'active';?>" onclick="location='<?php echo CURRENT_URL; ?>?tab=students'"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="14" viewBox="0 0 22 14">
  <path id="ic_people_outline_24px" d="M16.5,13A11.987,11.987,0,0,0,12,14a11.8,11.8,0,0,0-4.5-1C5.33,13,1,14.08,1,16.25V19H23V16.25C23,14.08,18.67,13,16.5,13Zm-4,4.5H2.5V16.25c0-.54,2.56-1.75,5-1.75s5,1.21,5,1.75Zm9,0H14V16.25a1.819,1.819,0,0,0-.52-1.22,9.647,9.647,0,0,1,3.02-.53c2.44,0,5,1.21,5,1.75ZM7.5,12A3.5,3.5,0,1,0,4,8.5,3.5,3.5,0,0,0,7.5,12Zm0-5.5a2,2,0,1,1-2,2A2.006,2.006,0,0,1,7.5,6.5Zm9,5.5A3.5,3.5,0,1,0,13,8.5,3.5,3.5,0,0,0,16.5,12Zm0-5.5a2,2,0,1,1-2,2A2.006,2.006,0,0,1,16.5,6.5Z" transform="translate(-1 -5)"/>
</svg>
 <span>Students</span></span></li>
            <li><span class="tablinks <?php if(isset($_GET['tab']) && $_GET['tab']== 'messages') echo 'active';?>" onclick="location='<?php echo CURRENT_URL; ?>?tab=messages'"><svg width="24" height="20" viewBox="0 0 24 20" xmlns="http://www.w3.org/2000/svg">
<path d="M7.8 0C12.1088 0 15.6 2.955 15.6 6.6C15.6 10.245 12.1088 13.2 7.8 13.2C7.09875 13.2 6.42 13.1138 5.77125 12.9675C4.62375 13.68 2.96738 14.4 0.935625 14.4C0.561375 14.4 0.222375 14.1788 0.075675 13.8338C-0.0711 13.4888 -0.000277501 13.0913 0.252713 12.8213C0.27225 12.8063 1.10175 11.9025 1.71488 10.7213C0.64425 9.5925 0 8.16 0 6.6C0 2.955 3.49238 0 7.8 0ZM6.1725 11.1788C6.72 11.3363 7.2675 11.4 7.8 11.4C11.1075 11.4 13.8 9.2475 13.8 6.6C13.8 3.9525 11.1075 1.8 7.8 1.8C4.4925 1.8 1.8 3.9525 1.8 6.6C1.8 7.92 2.46413 8.895 3.02138 9.48375L3.90375 10.4175L3.31163 11.5538C3.17775 11.7788 3.02738 12.0713 2.87063 12.3188C3.53475 12.1275 4.18875 11.8313 4.82625 11.4038L5.4525 11.0475L6.1725 11.1788ZM16.56 4.8075C20.7 4.965 24 7.85625 24 11.4C24 12.96 23.355 14.3925 22.2863 15.5213C22.8975 16.7025 23.7263 17.6063 23.7488 17.6213C24 17.8913 24.0713 18.2888 23.8913 18.6338C23.7788 18.9788 23.4375 19.2 23.0625 19.2C21.0338 19.2 19.3763 18.48 18.2288 17.7675C17.58 17.9138 16.9013 18 16.2 18C13.125 18 10.4663 16.4925 9.195 14.3063C9.84375 14.22 10.4663 14.0738 11.0588 13.8713C12.1088 15.2663 14.0213 16.2 16.2 16.2C16.7325 16.2 17.28 16.1363 17.8275 15.9788L18.5475 15.8475L19.1738 16.2038C19.8113 16.6313 20.4638 16.9275 21.1313 17.1188C20.9738 16.8713 20.8238 16.5788 20.6888 16.3538L20.0963 15.2175L20.9775 14.2838C21.5363 13.6988 22.2 12.72 22.2 11.4C22.2 8.91375 19.8263 6.86625 16.7663 6.6225L16.8 6.6C16.8 5.98125 16.7175 5.38125 16.56 4.8075Z" />
</svg>
 <span>Messages</span></span></li>
            <li>
                <span class="tablinks <?php if(isset($_GET['tab']) && $_GET['tab']== 'my_teaching_plan' && !isset($_GET['subtab'])) echo 'active';?>" onclick="location='<?php echo CURRENT_URL; ?>?tab=my_teaching_plan'"><svg id="quiz_black_24dp" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
  <g id="Group_3087" data-name="Group 3087">
    <path id="Path_9232" data-name="Path 9232" d="M0,0H24V24H0Z" fill="none"/>
  </g>
  <g id="Group_3088" data-name="Group 3088">
    <path id="Path_9233" data-name="Path 9233" d="M4,6H2V20a2.006,2.006,0,0,0,2,2H18V20H4ZM20,2H8A2.006,2.006,0,0,0,6,4V16a2.006,2.006,0,0,0,2,2H20a2.006,2.006,0,0,0,2-2V4A2.006,2.006,0,0,0,20,2Zm0,14H8V4H20Zm-6.49-5.84c.41-.73,1.18-1.16,1.63-1.8A1.234,1.234,0,0,0,14,6.42a1.589,1.589,0,0,0-1.5,1.23l-1.37-.57A2.98,2.98,0,0,1,13.99,5,2.829,2.829,0,0,1,16.5,6.26a2.507,2.507,0,0,1,.01,2.57c-.63.93-1.23,1.21-1.56,1.81-.13.24-.18.4-.18,1.18H13.25A3.384,3.384,0,0,1,13.51,10.16Zm-.56,3.79A1.035,1.035,0,0,1,14,12.91,1.045,1.045,0,0,1,14,15,1.05,1.05,0,0,1,12.95,13.95Z"/>
  </g>
</svg> <span>My Teaching Plan</span></span>

                <ul id="my_teaching_plan_sublinks" class="my_teaching_plan_sublinks" <?php if(isset($_GET['tab']) && $_GET['tab'] == 'my_teaching_plan') echo 'style="display:block;"';?>>
                    <li>
                        <span class="my_teaching_plan_tablinks <?php if(isset($_GET['tab']) && $_GET['tab'] == 'my_teaching_plan' &&  isset($_GET['subtab']) && $_GET['subtab']=='assessments') echo 'sublink_active';?>" onclick="location='<?php echo CURRENT_URL;?>?tab=my_teaching_plan&subtab=assessments'">Assessments</span>
                    </li>

                    <li>
                        <span class="my_teaching_plan_tablinks <?php if(isset($_GET['tab']) && $_GET['tab']== 'my_teaching_plan' && isset($_GET['subtab']) && $_GET['subtab']=='courses') echo 'sublink_active';?>" onclick="location='<?php echo CURRENT_URL; ?>?tab=my_teaching_plan&subtab=courses'">Courses</span>
                    </li>
                </ul>
            </li>
            <li><span class="tablinks <?php if(isset($_GET['tab']) && $_GET['tab']== 'progress') echo 'active';?>" onclick="location='<?php echo CURRENT_URL; ?>?tab=progress'"> <svg id="leaderboard_black_24dp" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
  <rect id="Rectangle_449" data-name="Rectangle 449" width="24" height="24" fill="none"/>
  <g id="Group_3027" data-name="Group 3027" transform="translate(-2)">
    <path id="Path_9218" data-name="Path 9218" d="M16,11V3H8V9H2V21H22V11ZM10,5h4V19H10ZM4,11H8v8H4Zm16,8H16V13h4Z"/>
  </g>
</svg> <span>Progress Reports</span></span></li>
        </ul>
    </div>
    <div class="bottom_links">
        <ul class="links">
            <li><span class="tablinks <?php if(isset($_GET['tab']) && ($_GET['tab']== 'my_account' || $_GET['tab']== 'account')) echo 'active';?>" onclick="location='<?php echo CURRENT_URL; ?>?tab=my_account'"><svg id="settings_black_24dp" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
  <path id="Path_9223" data-name="Path 9223" d="M0,0H24V24H0Z" fill="none"/>
  <path id="Path_9224" data-name="Path 9224" d="M19.43,12.98A7.793,7.793,0,0,0,19.5,12a7.793,7.793,0,0,0-.07-.98l2.11-1.65a.5.5,0,0,0,.12-.64l-2-3.46a.5.5,0,0,0-.44-.25.467.467,0,0,0-.17.03l-2.49,1a7.306,7.306,0,0,0-1.69-.98l-.38-2.65A.488.488,0,0,0,14,2H10a.488.488,0,0,0-.49.42L9.13,5.07a7.683,7.683,0,0,0-1.69.98l-2.49-1a.566.566,0,0,0-.18-.03.5.5,0,0,0-.43.25l-2,3.46a.493.493,0,0,0,.12.64l2.11,1.65A7.931,7.931,0,0,0,4.5,12a7.931,7.931,0,0,0,.07.98L2.46,14.63a.5.5,0,0,0-.12.64l2,3.46a.5.5,0,0,0,.44.25.467.467,0,0,0,.17-.03l2.49-1a7.306,7.306,0,0,0,1.69.98l.38,2.65A.488.488,0,0,0,10,22h4a.488.488,0,0,0,.49-.42l.38-2.65a7.683,7.683,0,0,0,1.69-.98l2.49,1a.566.566,0,0,0,.18.03.5.5,0,0,0,.43-.25l2-3.46a.5.5,0,0,0-.12-.64Zm-1.98-1.71a5.343,5.343,0,0,1,.05.73c0,.21-.02.43-.05.73l-.14,1.13.89.7,1.08.84-.7,1.21-1.27-.51-1.04-.42-.9.68a5.857,5.857,0,0,1-1.25.73l-1.06.43-.16,1.13L12.7,20H11.3l-.19-1.35-.16-1.13-1.06-.43a5.674,5.674,0,0,1-1.23-.71l-.91-.7-1.06.43-1.27.51-.7-1.21,1.08-.84.89-.7-.14-1.13c-.03-.31-.05-.54-.05-.74s.02-.43.05-.73l.14-1.13-.89-.7L4.72,8.6l.7-1.21,1.27.51,1.04.42.9-.68a5.857,5.857,0,0,1,1.25-.73l1.06-.43.16-1.13L11.3,4h1.39l.19,1.35.16,1.13,1.06.43a5.674,5.674,0,0,1,1.23.71l.91.7,1.06-.43,1.27-.51.7,1.21-1.07.85-.89.7.14,1.13ZM12,8a4,4,0,1,0,4,4A4,4,0,0,0,12,8Zm0,6a2,2,0,1,1,2-2A2.006,2.006,0,0,1,12,14Z"/>
</svg> <span> My Account</span></span></li>
            <li><span class="tablinks <?php if(isset($_GET['tab']) && $_GET['tab']== 'refer') echo 'active';?>" onclick="location='<?php echo CURRENT_URL; ?>?tab=refer'"><svg id="thumb_up_black_24dp" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
  <path id="Path_9225" data-name="Path 9225" d="M0,0H24V24H0ZM0,0H24V24H0Z" fill="none"/>
  <path id="Path_9226" data-name="Path 9226" d="M9,21h9a1.987,1.987,0,0,0,1.84-1.22l3.02-7.05A1.976,1.976,0,0,0,23,12V10a2.006,2.006,0,0,0-2-2H14.69l.95-4.57.03-.32a1.505,1.505,0,0,0-.44-1.06L14.17,1,7.58,7.59A1.987,1.987,0,0,0,7,9V19A2.006,2.006,0,0,0,9,21ZM9,9l4.34-4.34L12,10h9v2l-3,7H9ZM1,9H5V21H1Z"/>
</svg>
 <span>Refer a Teacher</span></span></li>
            <li><span class="tablinks <?php if(isset($_GET['tab']) && $_GET['tab']== 'help') echo 'active';?>" onclick="location='<?php echo CURRENT_URL; ?>?tab=help'"><svg id="help_outline_black_24dp" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
  <path id="Path_9227" data-name="Path 9227" d="M0,0H24V24H0Z" fill="none"/>
  <path id="Path_9228" data-name="Path 9228" d="M11,18h2V16H11ZM12,2A10,10,0,1,0,22,12,10,10,0,0,0,12,2Zm0,18a8,8,0,1,1,8-8A8.011,8.011,0,0,1,12,20ZM12,6a4,4,0,0,0-4,4h2a2,2,0,0,1,4,0c0,2-3,1.75-3,5h2c0-2.25,3-2.5,3-5A4,4,0,0,0,12,6Z"/>
</svg>
 <span>Help</span></span></li>
        </ul>
    </div>
</div>
</div>