(function($){
    $(document).ready(function(){
        console.log($('.wpProQuiz_button_reShowQuestion'));
        $('.wpProQuiz_button_reShowQuestion').on('click', function(){
            let interval_id = setInterval(() => {
                console.log('Interval is extecuting');
                let elem = $('.wpProQuiz_AnswerMessage');
                if(elem.length){
                    clearInterval(interval_id);
                    console.log('Clearing Interval');

                    MathJax.Hub.Queue(["Typeset", MathJax.Hub, document.querySelector('.wpProQuiz_quiz')]);
                }
            }, 300);
        })
    });
})(jQuery)