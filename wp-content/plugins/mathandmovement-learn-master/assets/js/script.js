jQuery(document).ready(function(){	

	var add_categories_html = '<div class="postbox h5p-sidebar"><div role="button" class="h5p-toggle" tabindex="0" aria-expanded="true" aria-label="Toggle panel"></div><h2>Categories</h2><div class="h5p-panel"><textarea rows="2" name="categories" class="h5p-categories"></textarea><p class="howto">Separate categories with commas</p></div></div>';

	var view_categories_html = '<div class="postbox h5p-sidebar view_custom_categories"><h2>Categories</h2><div class="h5p-action-bar-settings h5p-panel"><p>No Categories</p></div></div>';


	jQuery(".h5p-content_page_h5p_new #h5p-content-form").append(add_categories_html); 

	jQuery(".toplevel_page_h5p .h5p-wp-admin-wrapper").append(view_categories_html);

   	const urlParams = new URLSearchParams(window.location.search);
	const current_content_id = urlParams.get('id');
/********** Get categories *********/
	jQuery.ajax({
    	url: mathandmovementAjaxScript.ajax_url,
    	type: "POST",
    	data: {
    		action: "display_categories",
    		"current_content_id": current_content_id
    	},
    	success: function(response){
    		jQuery(".h5p-categories").text(response);
    		jQuery(".view_custom_categories p").text(response);
    	}
    });

/********** Insert Categories ************/
	jQuery("div#major-publishing-actions input[name=submit-button]").click(function(){
	   	var categories = jQuery(".h5p-categories").val();
	   	

	    console.log(categories);
	    jQuery.ajax({
	    	url: mathandmovementAjaxScript.ajax_url,
	    	type: "POST",
	    	data: {
	    		action: "custom_create_categories_h5p",
	    		"categories": categories,
	    		"current_content_id": current_content_id
	    	},
	    	success: function(response){
	    		console.log("Categories Created");
	    	}
	    });
	});

	/************* Assign assessments to courses*****************/

	jQuery("button#assign").click(function(){
		var courses_assignment_data = [];
		jQuery("tr[data-name=course]").each(function(){
		    var course_id = jQuery(this).attr("course_id");
		    var pre_assessment = jQuery(this).find("select.form-select.pre_assessment").val();
		    var post_assessment = jQuery(this).find("select.form-select.post_assessment").val();

		    courses_assignment_data.push({course_id: course_id, pre_assessment: pre_assessment,post_assessment: post_assessment});
		});

		console.log(courses_assignment_data);

	    jQuery.ajax({
	    	url: mathandmovementAjaxScript.ajax_url,
	    	type: "POST",
	    	data: {
	    		action: "assign_assessment_ajax",
	    		"assignment": courses_assignment_data
	    	},
	    	success: function(response){
	    		console.log("assigned");
	    	}
	    });
	});
});