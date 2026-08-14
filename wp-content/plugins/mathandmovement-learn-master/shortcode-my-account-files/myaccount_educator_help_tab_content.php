<div id="help" class="tabcontent">
    <h2>Help</h2>
    <div class="help_tab">
        <div class="help_tab_first">
            <h3>Hi! How can we help you?</h3>
            <div class="search_help" style="display:none;">
                 <!-- <form id="faq-search-form"> -->
                    <input type="text" name="custom_search_input" class="custom_search_help"
                        placeholder="Ask a question...">
                    <button class="custom_help_btn">
                        <i class="custom fa fa-search"></i>
                    </button>
                <!-- </form> -->
            </div>
        </div>

        <div class="help_tab_content">
          <p>Check out our FAQs below. Not seeing your question? Contact our team and we'll get back to you soon: <strong>support@mathandmovement.com</strong></p>
        </div>

        <div class="help_tab_second">
            <button class="help_tab_second_btn <?php echo !isset($_GET['nav']) || $_GET['nav']== 'general' ? "educator_help_active" :"";?>" onclick="window.location.href='<?php echo CURRENT_URL.'?tab=help&nav=general';?>'">General</button>
            <button class="help_tab_second_btn <?php echo isset($_GET['nav']) && $_GET['nav']== 'products' ? "educator_help_active" :"";?>" onclick="window.location.href='<?php echo CURRENT_URL.'?tab=help&nav=products';?>'">Products</button>
            <button class="help_tab_second_btn <?php echo isset($_GET['nav']) && $_GET['nav']== 'orders' ? "educator_help_active" :"";?>" onclick="window.location.href='<?php echo CURRENT_URL.'?tab=help&nav=orders';?>'">Orders</button>
            <button class="help_tab_second_btn <?php echo isset($_GET['nav']) && $_GET['nav']== 'classroom' ? "educator_help_active" :"";?>" onclick="window.location.href='<?php echo CURRENT_URL.'?tab=help&nav=classroom';?>'">Classrooms</button>
        </div>

        
        <?php 
        if(!isset($_GET['nav']) || $_GET['nav'] == 'general'): 


            $args = array(
                'post_type' => 'faq',
                'tax_query' => array(
                    array(
                        'taxonomy' => 'faq-category', 
                        'field'    => 'slug',
                        'terms'    => 'general',
                    ),
                ),
                'orderby' => 'ID', 
                'order' => 'ASC', 
            );

            $query = new WP_Query($args);

             echo '<div class="help_tab_third">';

            if ($query->have_posts()) :
                while ($query->have_posts()) : $query->the_post();?>

                    <div class="accordian-main">
                        <div class="accordian-custom">
                            <span class="accordian-title"><?php echo get_the_title();?></span>
                            <button class="arrordian_btn_custom"><i class="fa fa-plus-circle" aria-hidden="true"></i></button>
                        </div>
                        
                        <div class="accordian-hidden" style="display:none"><?php echo the_content();?>
                        </div>
                    </div>


                <?php
                endwhile;
                wp_reset_postdata();
            else :
                echo 'No FAQs found';
            endif;?>
                
            </div>
        <?php 
        endif; ?>

        <?php 
        if(isset($_GET['nav']) && $_GET['nav'] == 'products'): 

            $args = array(
                'post_type' => 'faq',
                'tax_query' => array(
                    array(
                        'taxonomy' => 'faq-category', 
                        'field'    => 'slug',
                        'terms'    => 'products',
                    ),
                ),
                'orderby' => 'ID', 
                'order' => 'ASC', 
            );

            $query = new WP_Query($args);

             echo '<div class="help_tab_third">';

            if ($query->have_posts()) :
                while ($query->have_posts()) : $query->the_post();?>

                    <div class="accordian-main">
                        <div class="accordian-custom">
                            <span class="accordian-title"><?php echo get_the_title();?></span>
                            <button class="arrordian_btn_custom"><i class="fa fa-plus-circle" aria-hidden="true"></i></button>
                        </div>
                        
                        <div class="accordian-hidden" style="display:none"><?php echo the_content();?>
                        </div>
                    </div>


                <?php
                endwhile;
                wp_reset_postdata();
            else :
                echo 'No FAQs found';
            endif;?>
                
            </div>

            
        <?php 
        endif; ?>

        <?php 
        if(isset($_GET['nav']) && $_GET['nav'] == 'orders'): 


            $args = array(
                'post_type' => 'faq',
                'tax_query' => array(
                    array(
                        'taxonomy' => 'faq-category', 
                        'field'    => 'slug',
                        'terms'    => 'orders',
                    ),
                ),
                'orderby' => 'ID', 
                'order' => 'ASC', 
            );

            $query = new WP_Query($args);

             echo '<div class="help_tab_third">';

            if ($query->have_posts()) :
                while ($query->have_posts()) : $query->the_post();?>

                    <div class="accordian-main">
                        <div class="accordian-custom">
                            <span class="accordian-title"><?php echo get_the_title();?></span>
                            <button class="arrordian_btn_custom"><i class="fa fa-plus-circle" aria-hidden="true"></i></button>
                        </div>
                        
                        <div class="accordian-hidden" style="display:none"><?php echo the_content();?>
                        </div>
                    </div>


                <?php
                endwhile;
                wp_reset_postdata();
            else :
                echo 'No FAQs found';
            endif;?>
                
            </div>


        <?php 
        endif; ?>

        <?php 
        if(isset($_GET['nav']) && $_GET['nav'] == 'classroom'): 


            $args = array(
                'post_type' => 'faq',
                'tax_query' => array(
                    array(
                        'taxonomy' => 'faq-category', 
                        'field'    => 'slug',
                        'terms'    => 'classrooms',
                    ),
                ),

                'orderby' => 'ID', 
                'order' => 'ASC', 
            );

            $query = new WP_Query($args);

             echo '<div class="help_tab_third">';

            if ($query->have_posts()) :
                while ($query->have_posts()) : $query->the_post();?>

                    <div class="accordian-main">
                        <div class="accordian-custom">
                            <span class="accordian-title"><?php echo get_the_title();?></span>
                            <button class="arrordian_btn_custom"><i class="fa fa-plus-circle" aria-hidden="true"></i></button>
                        </div>
                        
                        <div class="accordian-hidden" style="display:none"><?php echo the_content();?>
                        </div>
                    </div>


                <?php
                endwhile;
                wp_reset_postdata();
            else :
                echo 'No FAQs found';
            endif;?>
                
            </div>




        <?php 
        endif; ?>


        <div class="help_tab_next" style="display:none">
            <h3 class="help_tab_next_heading">Sorry , we can't find any results for your question.</h3>

            <div class="search_help">
                <input type="text" name="custom_search_input" class="custom_search_help"
                    placeholder="SEARCH">
                <button class="custom_help_btn">
                    <i class="custom fa fa-search"></i>
                </button>
            </div>

            <h3 class="help_tab_next_heading_next">Submit it to out team and we'll get back to you ASAP!</h3>

            <button class="help_tab_next_btn">SUBMIT QUESTION</button>

        </div>
    </div>
</div>

<script>
jQuery(document).ready(function(){
    jQuery('.accordian-custom').click(function(e){
        var icon = jQuery(this).find('.arrordian_btn_custom i');
        if(icon.hasClass('fa-plus-circle')){
            icon.removeClass('fa-plus-circle').addClass('fa-minus-circle');
        } else {
            icon.removeClass('fa-minus-circle').addClass('fa-plus-circle');
        }
        jQuery(this).next('.accordian-hidden').slideToggle(500);
    });



});

// ON KEY UP SEARCH FEATURE
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('.custom_search_help');
    const faqItems = document.querySelectorAll('.accordian-main');
    const noResults = document.querySelector('.no-results');

    searchInput.addEventListener('keyup', function() {
        const searchQuery = searchInput.value.toLowerCase();
        let hasResults = false;

        faqItems.forEach(item => {
            const title = item.querySelector('.accordian-title').textContent.toLowerCase();

            if (title.includes(searchQuery) || content.includes(searchQuery)) {
                item.style.display = 'block';
                hasResults = true;
            } else {
                item.style.display = 'none';
            }
        });

        if (!hasResults) {
            noResults.style.display = 'block';
        } else {
            noResults.style.display = 'none';
        }
    });
});


</script>