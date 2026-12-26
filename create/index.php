
<?php
$editToken = isset($_GET['edit']) ? htmlspecialchars($_GET['edit'], ENT_QUOTES, 'UTF-8') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formly - Form Editor</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div id="mainBody">
    <header class="topBar">
        <a class="brand" href="../">Formly</a>
        <span class="topNote">Form editor</span>
    </header>

    <main id="mainWindow">
        <section class="titleSec sections activeElement">
            <input type="text" class="headText textarea" id="formName" placeholder="Form Title" value="Untitled Form" maxlength="120">
            <textarea class="descText textarea" id="formDescription" placeholder="Form Description"></textarea>
        </section>

        <section class="quizBar sections">
            <div>
                <strong>Quiz mode</strong>
                <p>Turn this on to set correct answers and award points.</p>
            </div>
            <label class="switchLine"><input type="checkbox" id="quizMode"><span>Enable quiz</span></label>
        </section>

        <div id="questionsArea"></div>

        <div class="editorActions">
            <button class="btn secondaryBtn" id="addQuestion">+ Add question</button>
            <button class="btn secondaryBtn" id="addSection">+ Add section title</button>
        </div>

        <section class="sections shareArea">
            <div class="actionRow">
                <button class="btn primaryBtn" id="saveForm">Publish form</button>
                <button class="btn secondaryBtn hidden" id="saveChanges">Save changes</button>
                <button class="btn secondaryBtn hidden" id="showResponses">View responses</button>
                <button class="btn secondaryBtn hidden" id="stopResponses">Stop accepting responses</button>
            </div>
            <div id="statusText" class="statusText"></div>
            <div id="linksArea" class="linksArea hidden">
                <label>Respondent link</label>
                <div class="linkRow"><input id="viewLink" readonly><button class="btn secondaryBtn copyBtn" data-target="viewLink">Copy</button></div>
                <label>Edit link (keep this private)</label>
                <div class="linkRow"><input id="editLink" readonly><button class="btn secondaryBtn copyBtn" data-target="editLink">Copy</button></div>
            </div>
            <div id="responsesArea" class="responsesArea hidden"></div>
        </section>
    </main>
</div>

<div id="messageBox" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="messageTitle">
    <div class="modalContent messageContent"><h2 id="messageTitle">Something needs attention</h2><p id="messageText"></p><div class="actionRow"><button type="button" class="btn primaryBtn" id="messageClose">OK</button></div></div>
</div>

<div id="passwordBox" class="modal hidden">
    <div class="modalContent">
        <h2 id="passwordTitle">Create an edit password</h2>
        <p id="passwordDescription">Use at least 8 characters. You will need it to edit this form later.</p>
        <input type="password" id="passwordInput" placeholder="Edit password" autocomplete="current-password">
        <div id="passwordError" class="errorText"></div>
        <div class="actionRow"><button class="btn primaryBtn" id="passwordContinue">Continue</button><button class="btn secondaryBtn" id="passwordCancel">Cancel</button></div>
    </div>
</div>

<template id="questionTemplate">
    <section class="questSec sections">
        <div class="questionTop">
            <textarea class="questionInput textarea" placeholder="Question"></textarea>
            <select class="questionType">
                <option value="multiple_choice">Multiple choice</option>
                <option value="checkboxes">Checkboxes</option>
                <option value="dropdown">Dropdown</option>
                <option value="short_answer">Short answer</option>
                <option value="paragraph">Paragraph</option>
            </select>
        </div>
        <textarea class="questionDescription" placeholder="Description (optional)"></textarea>
        <div class="optionsArea"></div>
        <button class="addOption">+ Add option</button>
        <div class="answerKeyArea hidden">
            <div class="answerKeyTitle">Correct answer(s)</div>
            <div class="correctOptions"></div>
            <div class="shortCorrect hidden"><input type="text" class="correctText" placeholder="Exact correct answer"></div>
            <label class="pointsLine">Points <input type="number" class="points" min="0" max="100" value="1"></label>
        </div>
        <div class="questionBottom">
            <label><input type="checkbox" class="requiredInput"> Required</label>
            <button class="deleteQuestion">Delete question</button>
        </div>
    </section>
</template>

<template id="optionTemplate">
    <div class="optionRow"><input type="text" class="optionText" placeholder="Option"><button type="button" class="removeOption" title="Remove option">×</button></div>
</template>

<script>
    var editToken = <?php echo json_encode($editToken); ?>;
</script>
<script src="main.js"></script>
</body>
</html>
