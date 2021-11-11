<?php

if (!isset($_GET['file'])) {
    $_GET['file'] = 'assets-commun/css/custom-styles.css';
    $_GET['mode'] = 'css';
}

if (isset($_POST['content']))
    file_put_contents($_GET['file'], $_POST['content']);
?>
<form method="post" id="form">
    <textarea hidden id="file-content" name="content"><?php echo file_get_contents($_GET['file']); ?></textarea>
</form>
<div id="content" style="height:100%;display:none;"></div>
<script type="text/javascript" src="/assets-commun/js/plugins/editors/ace/ace.js"></script>

<button style="position: absolute;
    top: 3px;
    right: 3px;
    z-index: 9;
    font-size: 20px;" type="submit"
        onclick="document.getElementById('file-content').value=content.getValue();document.getElementById('form').submit();">
    SAVE
</button>

<script>
    var content = ace.edit("content");

    content.setTheme("ace/theme/monokai");//crimson_editor
    content.getSession().setMode("ace/mode/<?php echo $_GET['mode']; ?>");
    content.setShowPrintMargin(false);
    document.getElementById("content").style.display = "block";

    content.setValue(document.getElementById('file-content').value)
</script>