(function($){
	'use strict';
	let quiz = null;
	let currentPage = 1;
	const revealedKeys = {};
	const questionsPerPage = 20;
	const supportedTypes = ['single','multiple','free_answer','cloze_answer','essay','sort_answer','matrix_sort_answer','assessment_answer','laq_jumbled_sentence','laq_swipe_questions','laq_calculated_formula','laq_jumble_dnd_sentence','laq_audio_questions'];
	const displayedTypes = supportedTypes.concat(['unsupported']);
	const typeLabels = {single:'Single choice',multiple:'Multiple choice',free_answer:'"Free" choice',sort_answer:'"Sorting" choice',matrix_sort_answer:'"Matrix Sorting" choice',cloze_answer:'Fill in the blank',assessment_answer:'Assessment',essay:'Essay / Open Answer',laq_jumbled_sentence:'Jumbled Sentence',laq_jumble_dnd_sentence:'Drag & Fill',laq_swipe_questions:'Swipe Questions',laq_calculated_formula:'Calculated Formula',laq_audio_questions:'Audio Questions',unsupported:'Unsupported'};
	const advancedTypes = ['laq_jumbled_sentence','laq_swipe_questions','laq_calculated_formula','laq_jumble_dnd_sentence','laq_audio_questions'];
	const modelOptions = {
		openai: {'gpt-5.6-luna':'GPT-5.6 Luna — economical','gpt-5.6-terra':'GPT-5.6 Terra — balanced','gpt-5.6-sol':'GPT-5.6 Sol — highest quality'},
		gemini: {'gemini-3.5-flash-lite':'Gemini 3.5 Flash-Lite — fastest','gemini-3.6-flash':'Gemini 3.6 Flash — recommended','gemini-3.1-pro-preview':'Gemini 3.1 Pro Preview — advanced reasoning'}
	};
	function renderProvider() {
		const provider=$('#ldqie-ai-provider').val() || 'openai', saved=LDQIE_AI.settings.models[provider], hasKey=LDQIE_AI.settings.has_keys[provider], keyPreview=(LDQIE_AI.settings.key_previews || {})[provider];
		$('#ldqie-ai-api-key').val('').attr('type','password').prop('readonly',false).removeData('revealed-saved');
		$('#ldqie-ai-toggle-key').attr({'aria-pressed':'false','aria-label':'Show API key'}).find('.dashicons').removeClass('dashicons-hidden').addClass('dashicons-visibility');
		$('#ldqie-ai-model').html(Object.entries(modelOptions[provider]).map(([v,l])=>`<option value="${v}"${v===saved?' selected':''}>${l}</option>`).join(''));
		$('#ldqie-ai-api-key').attr('placeholder',hasKey?'Saved — enter a new key to replace it':(provider==='gemini'?'Enter Gemini API key':'Enter ChatGPT / OpenAI API Key'));
		if (hasKey && keyPreview) $('#ldqie-ai-api-key').attr('placeholder',keyPreview);
	}

	function notice(message, error) {
		const box = $('#ldqie-ai-notice').removeAttr('hidden').toggleClass('notice-error', !!error).toggleClass('notice-success', !error);
		box.find('p').text(message);
		window.scrollTo({top: box.offset().top - 50, behavior: 'smooth'});
	}
	function responseMessage(xhr) {
		return xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ? xhr.responseJSON.data.message : LDQIE_AI.messages.unknownError;
	}
	function esc(value) { return $('<div>').text(value == null ? '' : value).html(); }
	function titleFor(q, index) { return (q.title || '').trim() || `Question ${index + 1}`; }
	function rowActions() { return '<span class="ldqie-ai-answer-actions"><button type="button" class="button-link-delete ldqie-ai-delete-answer">Delete answer</button><span class="dashicons dashicons-move ldqie-ai-move" title="Move"></span></span>'; }
	function answerRow(type,value,index,q,rowIndex) {
		if(type==='matrix_sort_answer') return `<li class="ldqie-ai-answer-row"><input class="pair-left" type="text" value="${esc(value.left||'')}" placeholder="Question"><input class="pair-right" type="text" value="${esc(value.right||'')}" placeholder="Answer">${rowActions()}</li>`;
		if(['laq_jumbled_sentence','laq_jumble_dnd_sentence'].includes(type)) return `<li class="ldqie-ai-answer-row"><input class="group-code" type="text" value="${esc(value.code||'')}" placeholder="Short Code"><textarea class="group-choices" placeholder="Values (one per line)">${esc((value.choices||[]).join('\n'))}</textarea><input class="group-correct" type="text" value="${esc(value.correct||'')}" placeholder="Correct">${rowActions()}</li>`;
		if(type==='laq_calculated_formula') return `<li class="ldqie-ai-answer-row"><input class="variable-name" type="text" value="${esc(value.name||'')}" placeholder="Variable"><input class="variable-min" type="number" step="any" value="${esc(value.min)}" placeholder="Min"><input class="variable-max" type="number" step="any" value="${esc(value.max)}" placeholder="Max">${rowActions()}</li>`;
		const swipeAnswer=String((q.correct_answers||[])[rowIndex]||'').toLowerCase(), checked=type==='laq_swipe_questions'?(['true','right','yes','correct','1'].includes(swipeAnswer)?' checked':''):((q.correct_answers||[]).includes(value)?' checked':''), control=type==='laq_swipe_questions'?`<label class="ldqie-ai-answer-choice"><input type="checkbox" name="correct-${index}"${checked}>Right / True</label>`:(['single','multiple'].includes(type)?`<input type="${type==='single'?'radio':'checkbox'}" name="correct-${index}"${checked}>`:'');
		return `<li class="ldqie-ai-answer-row ldqie-ai-option">${control}<textarea class="option">${esc(value||'')}</textarea>${rowActions()}</li>`;
	}
	function answersSection(q,index) {
		let values=q.options||[];
		if(q.type==='matrix_sort_answer') values=q.pairs||[]; else if(['free_answer','cloze_answer','assessment_answer'].includes(q.type)) values=q.correct_answers||[]; else if(['laq_jumbled_sentence','laq_jumble_dnd_sentence'].includes(q.type)) values=q.groups||[]; else if(q.type==='laq_calculated_formula') values=q.variables||[]; else if(['essay','laq_audio_questions'].includes(q.type)) values=[];
		const sub=['laq_jumbled_sentence','laq_jumble_dnd_sentence','laq_calculated_formula'].includes(q.type)?`<label>Question<textarea class="sub-question-text">${esc(q.sub_question_text||'')}</textarea></label>`:'', formula=q.type==='laq_calculated_formula'?`<label>Formula<input class="formula" type="text" value="${esc(q.formula||'')}"></label>`:'', noAnswer=['essay','laq_audio_questions'].includes(q.type);
		const addAnswerButton=noAnswer?'':'<button type="button" class="button button-primary ld-qie-button ldqie-ai-add-answer">Add new answer</button>';
		return `<fieldset class="ldqie-ai-answers"><legend>Answer required</legend>${sub}${formula}<ul>${values.map((v,rowIndex)=>answerRow(q.type,v,index,q,rowIndex)).join('')}</ul>${noAnswer?'<p class="description">This question type does not require a predefined correct answer.</p>':''}${addAnswerButton}</fieldset>`;
	}
	function initEditors(){ if(!window.wp||!wp.editor||!wp.editor.initialize)return; $('.ldqie-ai-rich-text').each(function(){if(this.id&&!$(this).data('editor-ready')){wp.editor.initialize(this.id,{tinymce:{wpautop:true,toolbar1:'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo',setup:function(editor){editor.on('change keyup',function(){editor.save();$(editor.getElement()).trigger('change');});}},quicktags:true,mediaButtons:true});$(this).data('editor-ready',true);}}); }
	function richValue(el){const editor=window.tinymce&&tinymce.get(el.attr('id'));return editor&&editor.initialized&&!editor.isHidden()?editor.getContent():el.val();}
	function setRichValue(el,value){el.val(value||'');const editor=window.tinymce&&tinymce.get(el.attr('id'));if(editor)editor.setContent(value||'');}

	function questionErrors(q, index, format) {
		const errors = [], number = index + 1, text = $('<div>').html(q.question_text || '').text().trim();
		if (!supportedTypes.includes(q.type)) errors.push(`Unsupported question type "${q.type || 'unknown'}".`);
		if (!text) errors.push('Question text is missing.');
		if (q.type === 'single') {
			if ((q.options || []).length < 2) errors.push('Single choice requires at least two options.');
			if ((q.correct_answers || []).length !== 1) errors.push('Single choice requires exactly one correct answer.');
		}
		if (q.type === 'multiple') {
			if ((q.options || []).length < 2) errors.push('Multiple choice requires at least two options.');
			if (!(q.correct_answers || []).length) errors.push('Multiple choice requires at least one correct answer.');
		}
		if (['single','multiple'].includes(q.type)) {
			(q.correct_answers || []).forEach(answer => {
				if (!(q.options || []).includes(answer)) errors.push(`Correct answer "${answer}" is not one of the options.`);
			});
		}
		if (['free_answer','cloze_answer'].includes(q.type) && !(q.correct_answers || []).length) errors.push('At least one accepted answer is required.');
		if (q.type === 'sort_answer' && (q.options || []).length < 2) errors.push('Sorting requires at least two items in their correct order.');
		if (q.type === 'matrix_sort_answer' && !(q.pairs || []).length) errors.push('Matrix Sorting requires at least one left/right pair.');
		if (q.type === 'assessment_answer' && !(q.correct_answers || []).length) errors.push('Assessment answer markup is required.');
		if (q.type === 'laq_swipe_questions' && ((q.options || []).length < 2 || (q.correct_answers || []).length !== (q.options || []).length)) errors.push('Swipe requires at least two statements and one Right/Left value for each statement.');
		if (advancedTypes.includes(q.type) && !LDQIE_AI.settings.advanced_active) errors.push('LearnDash Advanced Quizzes must be active.');
		if (['laq_jumbled_sentence','laq_jumble_dnd_sentence'].includes(q.type) && (!(q.sub_question_text||'').trim() || !(q.groups||[]).length)) errors.push('Placeholders and answer groups are required.');
		if (q.type === 'laq_calculated_formula') {
			if (!(q.sub_question_text||'').trim() || !(q.formula||'').trim() || !(q.variables||[]).length) errors.push('Formula and variable ranges are required.');
			else if ((q.variables||[]).some(v=>!(v.name||'').trim() || !(q.formula||'').includes(`[${v.name}]`) || !(q.sub_question_text||'').includes(`[${v.name}]`))) errors.push('Calculated variables must match the placeholders in the expression and formula.');
		}
		if (format === 'json' && advancedTypes.includes(q.type)) errors.push('Advanced Quiz types require XLSX or XLS.');
		if (format === 'docx' && ['essay','assessment_answer'].concat(advancedTypes).includes(q.type)) errors.push('This type is not supported by the current DOCX importer.');
		return errors.map(error => `Question ${number}: ${error}`);
	}

	function questionCard(q, index) {
		return `<div class="ldqie-ai-question" data-index="${index}">
			<div class="ldqie-ai-question-head">
				<strong>Question ${index + 1}</strong>
				<label><input type="checkbox" class="include-question"${q._include === false ? '' : ' checked'}> Include in import</label>
			</div>
			<p class="ldqie-ai-question-status"></p>
			<label>Title<input class="title" type="text" value="${esc(q.title)}"></label>
			<label>Type: <select class="type">${displayedTypes.map(t=>`<option value="${t}"${q.type===t?' selected':''}>${esc(typeLabels[t]||t)}</option>`).join('')}</select></label>
			<label class="ldqie-ai-rich-label">Question<textarea id="ldqie-ai-question-${index}" class="question-text ldqie-ai-rich-text">${esc(q.question_text)}</textarea></label>
			<label>Points<input class="points" type="number" min="0" step=".5" value="${esc(q.points)}"></label>
			${answersSection(q,index)}
			<label class="ldqie-ai-rich-label">Message with correct answer<textarea id="ldqie-ai-correct-${index}" class="message-with-correct-answer ldqie-ai-rich-text">${esc(q.message_with_correct_answer || '')}</textarea></label>
			<label class="ldqie-ai-rich-label">Message with incorrect answer<textarea id="ldqie-ai-incorrect-${index}" class="message-with-incorrect-answer ldqie-ai-rich-text">${esc(q.message_with_incorrect_answer || '')}</textarea></label>
			<label class="ldqie-ai-checkbox"><input type="checkbox" class="message-same-text"${q.message_same_text === true || q.message_same_text === 'yes' ? ' checked' : ''}> Use same text for correct and incorrect answers</label>
			<label class="ldqie-ai-rich-label">Hint<textarea id="ldqie-ai-hint-${index}" class="hint ldqie-ai-rich-text">${esc(q.hint)}</textarea></label>
			${q.warnings && q.warnings.length ? `<p class="ldqie-ai-warning">${esc(q.warnings.join(' '))}</p>` : ''}
		</div>`;
	}

	function readQuestions() {
		if (!quiz) return [];
		quiz.quiz_title = $('#ldqie-ai-review-title').val();
		quiz.passing_percentage = Number($('#ldqie-ai-review-pass').val());
		quiz.materials = richValue($('#ldqie-ai-review-materials'));
		quiz.certificate_awarded_for = $('#ldqie-ai-review-certificate-awarded').val() === '' ? '' : Number($('#ldqie-ai-review-certificate-awarded').val());
		quiz.course = $('#ldqie-ai-review-course').val();
		quiz.lesson_or_topic = $('#ldqie-ai-review-lesson-or-topic').val();
		quiz.certificate = $('#ldqie-ai-review-certificate').val();
		$('.ldqie-ai-question').each(function(){
			const el = $(this), options = [], pairs=[], groups=[], variables=[];
			el.find('.option').each(function(){ if ($(this).val().trim()) options.push($(this).val().trim()); });
			el.find('.ldqie-ai-answer-row').each(function(){const row=$(this);if(row.find('.pair-left').length)pairs.push({left:row.find('.pair-left').val(),right:row.find('.pair-right').val()});if(row.find('.group-code').length)groups.push({code:row.find('.group-code').val(),choices:row.find('.group-choices').val().split(/\r?\n/).filter(Boolean),correct:row.find('.group-correct').val()});if(row.find('.variable-name').length)variables.push({name:row.find('.variable-name').val(),min:Number(row.find('.variable-min').val()),max:Number(row.find('.variable-max').val())});});
			const questionIndex = Number(el.data('index'));
			const original = quiz.questions[questionIndex] || {};
			let correctAnswers = original.correct_answers || [];
			if (['single','multiple'].includes(el.find('.type').val())) {
				correctAnswers = [];
				el.find('.ldqie-ai-option input:checked').each(function(){ const value=$(this).siblings('.option').val().trim(); if(value) correctAnswers.push(value); });
			}
			if(el.find('.type').val()==='laq_swipe_questions') correctAnswers=el.find('.ldqie-ai-option').map(function(){return $(this).find('input').is(':checked')?'right':'left';}).get();
			if(['free_answer','cloze_answer','assessment_answer'].includes(el.find('.type').val())) correctAnswers=options;
			quiz.questions[questionIndex] = {
				title: el.find('.title').val(), type: el.find('.type').val(), question_text: richValue(el.find('.question-text')),
				points: Number(el.find('.points').val()), options: options,
				correct_answers: correctAnswers,
				message_with_correct_answer: richValue(el.find('.message-with-correct-answer')),
				message_with_incorrect_answer: richValue(el.find('.message-with-incorrect-answer')),
				message_same_text: el.find('.message-same-text').is(':checked') ? 'yes' : 'no',
				explanation: original.explanation || '', hint: richValue(el.find('.hint')),
				category: original.category || '', source_reference: original.source_reference || '',
				confidence: original.confidence == null ? 1 : original.confidence, warnings: original.warnings || [],
				pairs:pairs.length?pairs:(original.pairs||[]), sub_question_text:el.find('.sub-question-text').length?el.find('.sub-question-text').val():(original.sub_question_text||''), groups:groups.length?groups:(original.groups||[]), formula:el.find('.formula').length?el.find('.formula').val():(original.formula||''), variables:variables.length?variables:(original.variables||[]),
				_include: el.find('.include-question').is(':checked')
			};
		});
		return quiz.questions;
	}

	function renderPagination() {
		const total = quiz ? quiz.questions.length : 0;
		const pages = Math.max(1, Math.ceil(total / questionsPerPage));
		currentPage = Math.min(Math.max(1, currentPage), pages);
		if (pages <= 1) {
			$('.ldqie-ai-pagination').empty();
			return;
		}
		const first = ((currentPage - 1) * questionsPerPage) + 1;
		const last = Math.min(currentPage * questionsPerPage, total);
		let html = `<button type="button" class="button ldqie-ai-page" data-page="${currentPage - 1}"${currentPage === 1 ? ' disabled' : ''}>&lsaquo; Previous</button>`;
		for (let page = 1; page <= pages; page++) {
			if (pages > 9 && page !== 1 && page !== pages && Math.abs(page - currentPage) > 2) {
				if (page === 2 || page === pages - 1) html += '<span>&hellip;</span>';
				continue;
			}
			html += `<button type="button" class="button ldqie-ai-page${page === currentPage ? ' current' : ''}" data-page="${page}">${page}</button>`;
		}
		html += `<button type="button" class="button ldqie-ai-page" data-page="${currentPage + 1}"${currentPage === pages ? ' disabled' : ''}>Next &rsaquo;</button>`;
		html += `<span class="ldqie-ai-pagination-info">Showing ${first}-${last} of ${total} questions</span>`;
		$('.ldqie-ai-pagination').html(html);
	}

	function updateSummary() {
		if (!quiz) return {included:[], excluded:[]};
		const questions = readQuestions(), format = $('#ldqie-ai-output').val() || 'json', included = [], excluded = [];
		questions.forEach((q, index) => {
			const errors = questionErrors(q, index, format);
			const card = $(`.ldqie-ai-question[data-index="${index}"]`), status = card.find('.ldqie-ai-question-status');
			if (q._include !== false && !errors.length) {
				included.push(q);
				card.removeClass('is-excluded');
				status.removeClass('is-invalid').addClass('is-valid').text('Ready to import');
			} else {
				const reasons = q._include === false ? ['Excluded by reviewer.'].concat(errors) : errors;
				excluded.push({title:titleFor(q,index), reasons:reasons});
				card.addClass('is-excluded');
				status.removeClass('is-valid').addClass('is-invalid').text(reasons.join(' '));
			}
		});
		$('#ldqie-ai-found-count').text(questions.length);
		$('#ldqie-ai-import-count').text(included.length);
		$('#ldqie-ai-excluded-count').text(excluded.length);
		$('#ldqie-ai-excluded-wrap').prop('hidden', excluded.length === 0);
		$('#ldqie-ai-excluded-list').html(excluded.map(item=>`<tr><td>${esc(item.title)}</td><td>${esc(item.reasons.join(' '))}</td></tr>`).join(''));
		return {included:included, excluded:excluded};
	}

	function render() {
		if(window.wp&&wp.editor&&wp.editor.remove) $('.ldqie-ai-rich-text').each(function(){
			if(this.id&&$(this).data('editor-ready')) wp.editor.remove(this.id);
			$(this).removeData('editor-ready');
		});
		$('#ldqie-ai-review-title').val(quiz.quiz_title);
		$('#ldqie-ai-review-pass').val(quiz.passing_percentage || 80);
		setRichValue($('#ldqie-ai-review-materials'),quiz.materials || '');
		$('#ldqie-ai-review-certificate-awarded').val(quiz.certificate_awarded_for || '');
		$('#ldqie-ai-review-course').val(quiz.course || '');
		$('#ldqie-ai-review-lesson-or-topic').val(quiz.lesson_or_topic || '');
		$('#ldqie-ai-review-certificate').val(quiz.certificate || '');
		quiz.questions.forEach(q => { if (typeof q._include === 'undefined') q._include = true; if (typeof q.message_same_text === 'undefined') q.message_same_text = 'no'; });		const start = (currentPage - 1) * questionsPerPage;
		const visibleQuestions = quiz.questions.slice(start, start + questionsPerPage);
		$('#ldqie-ai-questions').html(visibleQuestions.map((question, offset) => questionCard(question, start + offset)).join(''));
		// Let TinyMCE calculate the Materials and question-editor layouts while visible.
		$('#ldqie-ai-review,#ldqie-ai-generate').removeAttr('hidden');
		renderPagination();
		// Validate the populated textarea values before TinyMCE's asynchronous setup.
		const summary=updateSummary();
		initEditors();
		if($.fn.sortable) $('.ldqie-ai-answers ul').sortable({handle:'.ldqie-ai-move'});
		return summary;
	}

	$('#ldqie-ai-settings-form').on('submit', function(e){
		e.preventDefault(); const keyWasRevealed=$('#ldqie-ai-api-key').data('revealed-saved') === true; const data = $(this).serializeArray().filter(item=>!(keyWasRevealed&&item.name==='api_key'));
		data.push({name:'action',value:'ld_qie_ai_save_settings'},{name:'nonce',value:LDQIE_AI.nonce});
		$.post(LDQIE_AI.ajaxUrl,data).done(function(r){
			notice(r.data.message,false);
			window.setTimeout(function(){ window.location.reload(); }, 500);
		}).fail(x=>notice(responseMessage(x),true));
	});
	$('#ldqie-ai-provider').on('change',renderProvider); renderProvider();
	$('#ldqie-ai-toggle-key').on('click',function(){
		const button=$(this), input=$('#ldqie-ai-api-key'), provider=$('#ldqie-ai-provider').val() || 'openai', keyPreview=(LDQIE_AI.settings.key_previews || {})[provider], visible=button.attr('aria-pressed') === 'true';
		function setVisible(show) {
			button.attr({'aria-pressed':show?'true':'false','aria-label':show?'Hide API key':'Show API key'}).find('.dashicons').toggleClass('dashicons-visibility',!show).toggleClass('dashicons-hidden',show);
			if (show && !input.val() && revealedKeys[provider]) input.val(revealedKeys[provider]).prop('readonly',true).data('revealed-saved',true);
			if (!show && input.data('revealed-saved') === true) input.val('').prop('readonly',false).removeData('revealed-saved').attr('placeholder',keyPreview);
			input.attr('type',show?'text':'password');
		}
		if (visible) { setVisible(false); return; }
		if (input.val() || revealedKeys[provider]) { setVisible(true); return; }
		if (!LDQIE_AI.settings.has_keys[provider]) return;
		button.prop('disabled',true);
		$.post(LDQIE_AI.ajaxUrl,{action:'ld_qie_ai_reveal_api_key',nonce:LDQIE_AI.nonce,provider:provider}).done(function(r){
			revealedKeys[provider]=r.data.api_key; setVisible(true);
		}).fail(function(x){ notice(responseMessage(x),true); }).always(function(){ button.prop('disabled',false); });
	});
	$('#ldqie-ai-upload-form').on('submit', function(e){
		e.preventDefault(); const form = new FormData(this);
		form.append('action','ld_qie_ai_analyze_document'); form.append('nonce',LDQIE_AI.nonce);
		$('.ldqie-ai-wrap').addClass('ldqie-ai-busy'); notice(LDQIE_AI.messages.analyzing,false);
		$.ajax({url:LDQIE_AI.ajaxUrl,type:'POST',data:form,processData:false,contentType:false,timeout:190000})
			.done(function(r){
				try {
					if(!r||!r.data||!r.data.quiz||!Array.isArray(r.data.quiz.questions)) throw new Error('The AI response did not contain readable quiz data.');
					quiz=r.data.quiz; currentPage=1; const summary=render();
					notice(`Found ${quiz.questions.length} questions. ${summary.included.length} will be imported and ${summary.excluded.length} will be excluded unless corrected.`,false);
				} catch(error) {
					notice(`The AI response was received but could not be displayed: ${error.message||error}`,true);
				}
			})
			.fail(x=>notice(responseMessage(x),true)).always(()=>$('.ldqie-ai-wrap').removeClass('ldqie-ai-busy'));
	});
	$(document).on('change','.ldqie-ai-option input[type=radio],.ldqie-ai-option input[type=checkbox]',function(){
		updateSummary();
	});
	$(document).on('input','.ldqie-ai-option .option',function(){
		const choice=$(this).siblings('input'); if(choice.is(':checked')) choice.trigger('change'); else updateSummary();
	});
	$(document).on('input change','.ldqie-ai-question input:not(.option),.ldqie-ai-question textarea,.ldqie-ai-question select,#ldqie-ai-output',updateSummary);
	$(document).on('click','.ldqie-ai-page',function(){
		if ($(this).prop('disabled')) return;
		readQuestions(); currentPage=Number($(this).data('page')); render();
		const reviewTop=$('#ldqie-ai-review').offset().top; window.scrollTo({top:reviewTop-40,behavior:'smooth'});
	});
	$('#ldqie-ai-add-question').on('click',function(){
		readQuestions(); quiz.questions.push({title:'',question_text:'',type:'single',options:['',''],correct_answers:[],pairs:[],sub_question_text:'',groups:[],formula:'',variables:[],explanation:'',hint:'',points:1,category:'',source_reference:'',confidence:1,warnings:[],_include:true}); currentPage=Math.ceil(quiz.questions.length/questionsPerPage); render();
	});
	$(document).on('change','.ldqie-ai-question .type',function(){
		readQuestions(); render();
	});
	$(document).on('click','.ldqie-ai-delete-answer',function(){ $(this).closest('.ldqie-ai-answer-row').remove(); updateSummary(); });
	$(document).on('click','.ldqie-ai-add-answer',function(){
		const card=$(this).closest('.ldqie-ai-question'), type=card.find('.type').val(), index=Number(card.data('index')), q=quiz.questions[index]||{}, value='';
		if(type==='matrix_sort_answer')value={left:'',right:''}; else if(['laq_jumbled_sentence','laq_jumble_dnd_sentence'].includes(type))value={code:'',choices:[],correct:''}; else if(type==='laq_calculated_formula')value={name:'',min:0,max:0};
		$(this).siblings('ul').append(answerRow(type,value,index,q,$(this).siblings('ul').children().length)); updateSummary();
	});
	$('#ldqie-ai-generate-button').on('click',function(){
		const summary=updateSummary();
		if (!summary.included.length) { notice('No questions are currently eligible for import. Correct or include at least one question.',true); return; }
		const generatedQuiz=$.extend(true,{},quiz); generatedQuiz.questions=summary.included.map(q=>{const copy=$.extend(true,{},q);delete copy._include;return copy;});
		const data={action:'ld_qie_ai_generate_template',nonce:LDQIE_AI.nonce,format:$('#ldqie-ai-output').val(),quiz:JSON.stringify(generatedQuiz)};
		$('.ldqie-ai-wrap').addClass('ldqie-ai-busy'); notice(LDQIE_AI.messages.generating,false);
		$.post(LDQIE_AI.ajaxUrl,data).done(function(r){
			$('#ldqie-ai-download').removeAttr('hidden').html(`<p><a class="button button-primary ld-qie-button" href="${esc(r.data.url)}" download>Download ${esc(r.data.filename)}</a> <a class="button button-primary ld-qie-button" href="${esc(r.data.importUrl)}">Open existing import option</a></p>`);
			notice(`${summary.included.length} questions included and ${summary.excluded.length} excluded. ${r.data.message}`,false);
		}).fail(function(x){
			const d=x.responseJSON&&x.responseJSON.data; notice(d&&d.errors?d.errors.join(' '):responseMessage(x),true);
		}).always(()=>$('.ldqie-ai-wrap').removeClass('ldqie-ai-busy'));
	});
	$('#ldqie-ai-import-now').on('click',function(){
		const questions=readQuestions(), included=[], excluded=[];
		questions.forEach((q,index)=>{ const errors=questionErrors(q,index,'xls'); if(q._include!==false&&!errors.length) included.push(q); else excluded.push({title:titleFor(q,index),reasons:q._include===false?['Excluded by reviewer.']:errors}); });
		if (!included.length) { notice('No questions are eligible for direct import. Correct or include at least one question.',true); return; }
		if (!window.confirm(`Import this quiz now with ${included.length} questions? ${excluded.length} questions will be excluded.`)) return;
		const generatedQuiz=$.extend(true,{},quiz); generatedQuiz.questions=included.map(q=>{const copy=$.extend(true,{},q);delete copy._include;return copy;});
		$('.ldqie-ai-wrap').addClass('ldqie-ai-busy'); notice('Generating the existing spreadsheet template and importing it...',false);
		$.post(LDQIE_AI.ajaxUrl,{action:'ld_qie_ai_import_now',nonce:LDQIE_AI.nonce,quiz:JSON.stringify(generatedQuiz)}).done(function(r){
			$('#ldqie-ai-download').removeAttr('hidden').html(`<p><a class="button button-primary ld-qie-button" href="${esc(r.data.quizzesUrl)}">View imported quizzes</a></p>`);
			notice(`${included.length} questions imported and ${excluded.length} excluded. ${r.data.message}`,false);
		}).fail(function(x){ const d=x.responseJSON&&x.responseJSON.data; notice(d&&d.errors?d.errors.join(' '):responseMessage(x),true); }).always(()=>$('.ldqie-ai-wrap').removeClass('ldqie-ai-busy'));
	});
})(jQuery);
