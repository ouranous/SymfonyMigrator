<?php

if (!isset($_GET['file'])) {
    $_GET['file'] = 'assets/css/custom-styles.css';
    $_GET['mode'] = 'css';
}

if (isset($_POST['content']))
    file_put_contents($_GET['file'], $_POST['content']);

if (isset($_POST['remove-cache'])) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://os-travel.com/update-git/shell.php?cmd=rm-cache&domaine={$_SERVER['SERVER_NAME']}");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_exec($ch);
    curl_close($ch);
}

if (isset($_POST['commit-push'])) {
    $ch = curl_init();
    $otherCMD = urlencode('git add ' . $_GET['file'] . ' && git commit -m "commit modif le ' . date('d/m/Y H:i') . '" && git push origin master');
    curl_setopt($ch, CURLOPT_URL, "https://os-travel.com/update-git/shell.php?otherCMD=$otherCMD&domaine={$_SERVER['SERVER_NAME']}");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_exec($ch);
    curl_close($ch);
}

?>
<form method="post" id="form">
    <textarea hidden id="file-content" name="content"><?php echo file_get_contents($_GET['file']); ?></textarea>
    <div style="width: 90%;text-align: right">
        <label>
            <input type="checkbox" name="remove-cache">
            Remove Cache
        </label>
        <label>
            <input type="checkbox" name="commit-push">
            Commit & Push
        </label>
    </div>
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