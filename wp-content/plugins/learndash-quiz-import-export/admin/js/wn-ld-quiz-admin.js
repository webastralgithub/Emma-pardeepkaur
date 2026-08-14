(function ($){
    $(document).ready(function(){
        let wn_qval = {},
            wnQuestions = {},
            $input = $('#learndash_builder_data');
        LearnDashData.outline.questions.forEach(q => {
            wn_qval[`sfwd-question:${q.ID}`] = {};
        });
        wnQuestions = JSON.stringify(wn_qval);
        setTimeout(function(){
            $input.val(wnQuestions);
            // console.log(learndash_builder_data.value);
        }, 1000);
        // console.log(wnQuestions);

        function wn_ld_qd () {
            $.ajax({
                url: wnLearnDashData.ajax_url,
                method: 'POST',
                data: {
                    action: 'wn_ld_get_quiz_questions',
                    quiz: wnLearnDashData.quiz, // Replace with actual quiz ID
                    nonce: wnLearnDashData.nonce
                },
                success: function(response) {
                    if (response.success) {
                        wnQuestions = JSON.stringify(response.data);
                        $input.val(wnQuestions);
                        // console.log(response.data); // { "sfwd-question:431": {...}, ... }
                    } else {
                        // console.error('Error:', response.data);
                    }
                },
                error: function(xhr) {
                    console.error('AJAX error:', xhr);
                }
            });
        }
        wn_ld_qd();

        $('[name="learndash-quiz-progress-settings[quiz_time_limit_enabled]"], [name="learndash-quiz-progress-settings[timeLimit][hh]"], [name="learndash-quiz-progress-settings[timeLimit][mn]"], [name="learndash-quiz-progress-settings[timeLimit][ss]"]').on('change', function(){
            wn_ld_qd();
        });

        const observer = new MutationObserver(() => {
            const currentVal = $input.val();
            if (currentVal !== wnQuestions) {
                $input.val(wnQuestions);
            }
        });

        observer.observe($input[0], {
            attributes: true,
            childList: true,
            characterData: true,
            subtree: true
        });
    });
})(jQuery);