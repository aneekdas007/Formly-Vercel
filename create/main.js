var questionsArea = document.getElementById('questionsArea');
var questionTemplate = document.getElementById('questionTemplate');
var optionTemplate = document.getElementById('optionTemplate');
var quizMode = document.getElementById('quizMode');
var activeEdit = false;
var editToken = new URLSearchParams(window.location.search).get('edit') || '';
var formSlug = '';
var viewLink = document.getElementById('viewLink');
var editLink = document.getElementById('editLink');
var statusText = document.getElementById('statusText');

var activeElement = null;

function setActiveElement(element) {
    if (activeElement) {
        activeElement.classList.remove('is-active');
    }

    activeElement = element;

    if (activeElement) {
        activeElement.classList.add('is-active');
    }

    const editorActions = document.querySelector('.editorActions');

    if (element && element.parentElement === questionsArea) {
        element.insertAdjacentElement('afterend', editorActions);
    } else {
        questionsArea.insertAdjacentElement('afterbegin', editorActions);
    }
}

function insertEditorElement(element, shouldActivate) {
    if (
        activeElement &&
        activeElement.isConnected &&
        activeElement.parentElement === questionsArea
    ) {
        activeElement.insertAdjacentElement('afterend', element);
    } else {
        questionsArea.appendChild(element);
    }

    if (shouldActivate !== false) {
        setActiveElement(element);
    }
}

function showMessage(message, title) {
    var box = document.getElementById('messageBox');
    document.getElementById('messageTitle').textContent = title || 'Something needs attention';
    document.getElementById('messageText').textContent = message;
    box.classList.remove('hidden');
    document.getElementById('messageClose').focus();
}

function validateForm() {
    var title = document.getElementById('formName');

    if (!title.value.trim()) {
        showMessage('Please enter a title for your form.');
        title.focus();
        title.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
    }

    var questions = Array.from(questionsArea.querySelectorAll('.questSec'));

    if (!questions.length) {
        showMessage('Your form must contain at least one question.');
        document.getElementById('addQuestion').scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });
        return false;
    }

    for (var question of questions) {
        var prompt = question.querySelector('.questionInput');

        if (!prompt.value.trim()) {
            showMessage('Every question needs a question title.');
            prompt.focus();
            prompt.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return false;
        }

        var type = question.querySelector('.questionType').value;

        if (['multiple_choice', 'checkboxes', 'dropdown'].includes(type)) {
            var options = Array.from(question.querySelectorAll('.optionText'))
                .filter(function(input) {
                    return input.value.trim() !== '';
                });

            if (options.length < 2) {
                showMessage('Each choice-based question must have at least 2 non-empty options.');
                question.scrollIntoView({ behavior: 'smooth', block: 'center' });

                var optionInputs = question.querySelectorAll('.optionText');
                var firstEmptyOption = Array.from(optionInputs).find(function(input) {
                    return !input.value.trim();
                });

                if (firstEmptyOption) {
                    firstEmptyOption.focus();
                } else {
                    question.querySelector('.addOption').focus();
                }

                return false;
            }
        }
    }

    return true;
}

function makeOption(question, value) {
    var option = optionTemplate.content.firstElementChild.cloneNode(true);
    option.querySelector('.optionText').value = value || '';
    question.querySelector('.optionsArea').appendChild(option);
}

function addSection(data, shouldActivate) {
    data = data || {};

    var section = document.createElement('section');
    section.className = 'sections titleSec sectionTitle';
    section.dataset.sectionId = data.id || ('s' + Date.now() + Math.random().toString(16).slice(2));

    var title = document.createElement('input');
    title.className = 'headText textarea';
    title.placeholder = 'Section title';
    title.value = data.prompt || 'Untitled Section';

    var description = document.createElement('textarea');
    description.className = 'descText textarea';
    description.placeholder = 'Section description';
    description.value = data.description || '';

    var remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'deleteSection';
    remove.textContent = 'Delete section';

    section.appendChild(title);
    section.appendChild(description);
    section.appendChild(remove);

    insertEditorElement(section, shouldActivate);

    return section;
}

function addQuestion(data, shouldActivate) {
    data = data || {};

    var question = questionTemplate.content.firstElementChild.cloneNode(true);
    question.dataset.questionId = data.id || ('q' + Date.now() + Math.random().toString(16).slice(2));

    question.querySelector('.questionInput').value = data.prompt || '';
    question.querySelector('.questionDescription').value = data.description || '';
    question.querySelector('.questionType').value = data.type || 'multiple_choice';
    question.querySelector('.requiredInput').checked = !!data.required;
    question.querySelector('.points').value = data.points === undefined ? 1 : data.points;

    var options = data.options && data.options.length ? data.options : ['Option 1', 'Option 2'];

    for (var i = 0; i < options.length; i++) {
        makeOption(question, options[i]);
    }

    insertEditorElement(question, shouldActivate);

    updateQuestionType(question);
    updateQuizMode();

    return question;
}

function updateQuestionType(question) {
    var type = question.querySelector('.questionType').value;
    var choiceType = ['multiple_choice', 'checkboxes', 'dropdown'].includes(type);

    question.querySelector('.optionsArea').classList.toggle('hidden', !choiceType);
    question.querySelector('.addOption').classList.toggle('hidden', !choiceType);
    question.querySelector('.shortCorrect').classList.toggle('hidden', choiceType);
    question.querySelector('.correctOptions').classList.toggle('hidden', !choiceType);
    question.querySelector('.answerKeyArea').classList.toggle('hidden', !quizMode.checked);

    if (choiceType) updateCorrectOptions(question);
}

function updateCorrectOptions(question, selected) {
    var type = question.querySelector('.questionType').value;
    var correctArea = question.querySelector('.correctOptions');
    var oldSelected = selected || [];

    if (!selected) {
        correctArea.querySelectorAll('input:checked').forEach(function(input) {
            oldSelected.push(input.value);
        });
    }

    correctArea.innerHTML = '';

    question.querySelectorAll('.optionText').forEach(function(option) {
        var label = document.createElement('label');
        var input = document.createElement('input');

        input.type = type === 'checkboxes' ? 'checkbox' : 'radio';
        input.name = question.dataset.questionId + '_correct';
        input.value = option.value;
        input.checked = oldSelected.includes(option.value);

        var text = document.createElement('span');
        text.textContent = option.value || 'Unnamed option';

        label.appendChild(input);
        label.appendChild(text);
        correctArea.appendChild(label);
    });
}

function updateQuizMode() {
    document.querySelectorAll('.questSec').forEach(function(question) {
        question.querySelector('.answerKeyArea').classList.toggle('hidden', !quizMode.checked);
    });
}

function readForm() {
    var questions = [];

    Array.from(questionsArea.children).forEach(function(item) {
        if (item.classList.contains('sectionTitle')) {
            questions.push({
                id: item.dataset.sectionId,
                type: 'section',
                prompt: item.querySelector('.headText').value.trim() || 'Untitled Section',
                description: item.querySelector('.descText').value.trim(),
                required: false,
                options: [],
                points: 0,
                correct_answers: []
            });
            return;
        }

        var question = item;

        if (!question.classList.contains('questSec')) return;

        var type = question.querySelector('.questionType').value;
        var correct = [];

        question.querySelectorAll('.correctOptions input:checked').forEach(function(input) {
            correct.push(input.value);
        });

        if (!['multiple_choice', 'checkboxes', 'dropdown'].includes(type)) {
            var text = question.querySelector('.correctText').value.trim();
            if (text) correct.push(text);
        }

        questions.push({
            id: question.dataset.questionId,
            prompt: question.querySelector('.questionInput').value.trim(),
            description: question.querySelector('.questionDescription').value.trim(),
            type: type,
            required: question.querySelector('.requiredInput').checked,
            options: Array.from(question.querySelectorAll('.optionText')).map(function(input) {
                return input.value.trim();
            }),
            points: quizMode.checked ? Number(question.querySelector('.points').value) : 0,
            correct_answers: quizMode.checked ? correct : []
        });
    });

    return {
        title: document.getElementById('formName').value.trim() || 'Untitled Form',
        description: document.getElementById('formDescription').value.trim(),
        quiz_mode: quizMode.checked,
        questions: questions
    };
}

function fillForm(form) {
    document.getElementById('formName').value = form.title || 'Untitled Form';
    document.title = (form.title || 'Untitled Form') + ' - Formly';
    document.getElementById('formDescription').value = form.description || '';

    quizMode.checked = !!form.quiz_mode;
    questionsArea.innerHTML = '';

    (form.questions || []).forEach(function(data) {
        if (data.type === 'section') {
            addSection(data, false);
            return;
        }

        var question = addQuestion(data, false);

        if (['multiple_choice', 'checkboxes', 'dropdown'].includes(data.type)) {
            updateCorrectOptions(question, data.correct_answers || []);
        } else {
            question.querySelector('.correctText').value = (data.correct_answers || [])[0] || '';
        }
    });

    if (!form.questions || form.questions.length === 0) {
        addQuestion(undefined, false);
    }

    updateQuizMode();
    setActiveElement(null);
}

async function sendRequest(action, data) {
    var response = await fetch('../api.php?action=' + encodeURIComponent(action), {
        method: 'POST',
        headers: Object.assign(
            { 'Content-Type': 'application/json' },
            editToken ? { 'X-Formly-Edit-Token': editToken } : {}
        ),
        body: JSON.stringify(data || {})
    });

    var responseText = await response.text();
    var result;

    try {
        result = JSON.parse(responseText);
    } catch (error) {
        throw new Error('The server returned an invalid response. Check the PHP server output for the underlying error.');
    }

    if (!response.ok || result.error) {
        throw new Error(result.error || 'Something went wrong.');
    }

    return result;
}

function showLinks(result) {
    viewLink.value = result.view_link || (window.location.origin + window.location.pathname.replace('/create/', '/view/') + '?form=' + formSlug);
    editLink.value = result.edit_link || window.location.href;
    document.getElementById('linksArea').classList.remove('hidden');
}

function showSavedButtons() {
    document.getElementById('saveForm').classList.add('hidden');
    document.getElementById('saveChanges').classList.remove('hidden');
    document.getElementById('showResponses').classList.remove('hidden');
    document.getElementById('stopResponses').classList.remove('hidden');
}

async function createForm(password) {
    var result = await sendRequest('create', {
        form: readForm(),
        password: password
    });

    activeEdit = true;
    formSlug = result.slug;
    editToken = result.edit_token;

    showLinks(result);
    showSavedButtons();

    history.replaceState(null, '', '?edit=' + encodeURIComponent(editToken));
    statusText.textContent = 'Your form is published. Share the respondent link.';
}

async function saveChanges() {
    var button = document.getElementById('saveChanges');

    button.disabled = true;
    button.textContent = 'Saving...';
    statusText.textContent = 'Saving changes...';

    try {
        await sendRequest('save', { form: readForm() });
        statusText.textContent = 'Changes saved.';
    } finally {
        button.disabled = false;
        button.textContent = 'Save changes';
    }
}

async function unlockForm(password) {
    var result = await sendRequest('unlock', {
        edit_token: editToken,
        password: password
    });

    activeEdit = true;
    formSlug = result.slug;

    fillForm(result.form);

    var base = window.location.href.split('?')[0];

    showLinks({
        edit_link: base + '?edit=' + editToken,
        view_link: base.replace('/create/', '/view/') + '?form=' + formSlug
    });

    showSavedButtons();

    statusText.textContent = result.accept_responses
        ? 'Form loaded. Changes are saved when you click Save changes.'
        : 'This form is no longer accepting responses.';
}

function showPasswordBox(isEdit) {
    var box = document.getElementById('passwordBox');

    document.getElementById('passwordTitle').textContent = isEdit
        ? 'Enter your edit password'
        : 'Create an edit password';

    document.getElementById('passwordDescription').textContent = isEdit
        ? 'Enter the password you set when creating this form.'
        : 'Use at least 8 characters. You will need it to edit this form later.';

    document.getElementById('passwordInput').value = '';
    document.getElementById('passwordError').textContent = '';

    box.classList.remove('hidden');
    document.getElementById('passwordInput').focus();
}

function showResponses(responses) {
    var area = document.getElementById('responsesArea');

    area.innerHTML = '<h3>Responses (' + responses.length + ')</h3>';

    if (!responses.length) {
        area.innerHTML += '<p>No responses yet.</p>';
    }

    responses.forEach(function(response, index) {
        var item = document.createElement('div');
        item.className = 'responseItem';

        var title = document.createElement('strong');
        title.textContent = 'Response ' + (index + 1) + ' · ' + new Date(response.submitted_at).toLocaleString();
        item.appendChild(title);

        if (response.score !== null) {
            var score = document.createElement('p');
            score.textContent = 'Score: ' + response.score + ' / ' + response.max_score;
            item.appendChild(score);
        }

        (response.answers || []).forEach(function(answer) {
            var answerBlock = document.createElement('div');
            answerBlock.className = 'responseAnswer';
            answerBlock.style.cssText = 'margin-top:14px;padding-top:12px;border-top:1px solid #e0e2e9;';

            var q = readForm().questions.find(function(question) {
                return question.id === answer.question_id;
            });

            var questionTitle = document.createElement('strong');
            questionTitle.style.cssText = 'display:block;margin-bottom:6px;';
            questionTitle.textContent = q ? q.prompt : answer.question_id;

            var answerText = document.createElement('p');
            answerText.style.cssText = 'margin:0;white-space:pre-wrap;overflow-wrap:anywhere;';

            var value = Array.isArray(answer.answer)
                ? answer.answer.join(', ')
                : answer.answer;

            answerText.textContent = value === null || value === undefined || value === ''
                ? '(No answer)'
                : String(value);

            answerBlock.appendChild(questionTitle);
            answerBlock.appendChild(answerText);
            item.appendChild(answerBlock);
        });

        area.appendChild(item);
    });

    area.classList.remove('hidden');
}

document.getElementById('formName').addEventListener('input', function() {
    document.title = (this.value.trim() || 'Untitled Form') + ' - Formly';
});

document.getElementById('messageClose').addEventListener('click', function() {
    document.getElementById('messageBox').classList.add('hidden');
});

document.getElementById('messageBox').addEventListener('click', function(e) {
    if (e.target === this) {
        this.classList.add('hidden');
    }
});

document.getElementById('addQuestion').addEventListener('click', function() {
    var question = addQuestion();
    question.querySelector('.questionInput').focus();
});

document.getElementById('addSection').addEventListener('click', function() {
    var section = addSection();
    section.querySelector('.headText').focus();
});

questionsArea.addEventListener('click', function(e) {
    var editorElement = e.target.closest('.questSec, .sectionTitle');

    if (editorElement) {
        setActiveElement(editorElement);
    }

    var question = e.target.closest('.questSec');

    if (e.target.classList.contains('deleteSection')) {
        var sectionToDelete = e.target.closest('.sectionTitle');

        if (activeElement === sectionToDelete) {
            setActiveElement(null);
        }

        sectionToDelete.remove();
        return;
    }

    if (e.target.classList.contains('deleteQuestion')) {
        if (document.querySelectorAll('.questSec').length > 1) {
            if (activeElement === question) {
                setActiveElement(null);
            }

            question.remove();
        } else {
            showMessage('A form needs at least one question.');
        }
        return;
    }

    if (e.target.classList.contains('addOption')) {
        makeOption(question, '');
        updateCorrectOptions(question);
        question.querySelector('.optionText:last-of-type').focus();
        return;
    }

    if (e.target.classList.contains('removeOption')) {
        var rows = question.querySelectorAll('.optionRow');

        if (rows.length > 2) {
            e.target.closest('.optionRow').remove();
        }

        updateCorrectOptions(question);
    }
});

questionsArea.addEventListener('focusin', function(e) {
    var editorElement = e.target.closest('.questSec, .sectionTitle');

    if (editorElement) {
        setActiveElement(editorElement);
    }
});

questionsArea.addEventListener('change', function(e) {
    var question = e.target.closest('.questSec');

    if (!question) return;

    if (e.target.classList.contains('questionType')) {
        updateQuestionType(question);
    }

    if (e.target.classList.contains('optionText')) {
        updateCorrectOptions(question);
    }
});

questionsArea.addEventListener('input', function(e) {
    if (e.target.classList.contains('optionText')) {
        var question = e.target.closest('.questSec');
        var selected = [];

        question.querySelectorAll('.correctOptions input:checked').forEach(function(input) {
            selected.push(input.value);
        });

        updateCorrectOptions(question, selected);
    }
});

quizMode.addEventListener('change', updateQuizMode);

// PUBLISH FORM
document.getElementById('saveForm').addEventListener('click', function(e) {
    e.preventDefault();

    if (!validateForm()) {
        return;
    }

    showPasswordBox(false);
});

// SAVE CHANGES
document.getElementById('saveChanges').addEventListener('click', async function(e) {
    e.preventDefault();

    if (!validateForm()) {
        return;
    }

    try {
        await saveChanges();
    } catch (error) {
        showMessage(error.message);
    }
});

// PASSWORD CONTINUE
document.getElementById('passwordContinue').addEventListener('click', async function() {
    var password = document.getElementById('passwordInput').value;
    var button = document.getElementById('passwordContinue');

    button.disabled = true;
    button.textContent = editToken ? 'Loading...' : 'Creating...';

    document.getElementById('passwordError').textContent = '';

    try {
        if (editToken) {
            await unlockForm(password);
        } else {
            await createForm(password);
        }

        document.getElementById('passwordBox').classList.add('hidden');
    } catch (error) {
        showMessage(error.message, 'Unable to continue');
    } finally {
        button.disabled = false;
        button.textContent = 'Continue';
    }
});

document.getElementById('passwordCancel').addEventListener('click', function() {
    document.getElementById('passwordBox').classList.add('hidden');
});

document.querySelectorAll('.copyBtn').forEach(function(button) {
    button.addEventListener('click', async function() {
        var input = document.getElementById(button.dataset.target);

        await navigator.clipboard.writeText(input.value);

        button.textContent = 'Copied';

        setTimeout(function() {
            button.textContent = 'Copy';
        }, 1200);
    });
});

document.getElementById('showResponses').addEventListener('click', async function() {
    try {
        var result = await sendRequest('responses', {});
        showResponses(result.responses || []);
    } catch (error) {
        showMessage(error.message);
    }
});

document.getElementById('stopResponses').addEventListener('click', async function() {
    try {
        await sendRequest('close_responses', {});
        statusText.textContent = 'This form is no longer accepting responses.';
    } catch (error) {
        showMessage(error.message);
    }
});

if (editToken) {
    showPasswordBox(true);
} else {
    addQuestion(undefined, false);
}
