<?php
/**
 * Reusable WHMCS-style Rich Markdown Toolbar Editor.
 * Expects: $editorName, $editorId, $editorValue, optional $predefined, optional $kbArticles
 */
$edId   = $editorId ?? 'bb-md-editor';
$edName = $editorName ?? 'message';
$edVal  = $editorValue ?? '';
?>
<div class="bb-editor">
  <div class="bb-editor-toolbar">
    <button type="button" class="bb-editor-btn fw-bold" data-md-action="bold" title="Bold">B</button>
    <button type="button" class="bb-editor-btn fst-italic" data-md-action="italic" title="Italic">I</button>
    <button type="button" class="bb-editor-btn" data-md-action="heading" title="Heading">H</button>
    <button type="button" class="bb-editor-btn" data-md-action="link" title="Insert Link"><i class="bi bi-link-45deg"></i></button>
    <button type="button" class="bb-editor-btn" data-md-action="ul" title="Bullet List"><i class="bi bi-list-ul"></i></button>
    <button type="button" class="bb-editor-btn" data-md-action="ol" title="Numbered List"><i class="bi bi-list-ol"></i></button>
    <button type="button" class="bb-editor-btn" data-md-action="code" title="Code"><i class="bi bi-code"></i></button>
    <button type="button" class="bb-editor-btn" data-md-action="quote" title="Quote"><i class="bi bi-chat-square-quote"></i></button>
    <button type="button" class="bb-editor-btn active-preview" data-md-action="preview" title="Toggle Preview">
      <i class="bi bi-search me-1"></i>Preview
    </button>
    <button type="button" class="bb-editor-btn" data-md-action="help" title="Markdown Help">?</button>
    <button type="button" class="bb-editor-btn ms-auto" data-md-action="fullscreen" title="Fullscreen">
      <i class="bi bi-arrows-fullscreen"></i>
    </button>
  </div>
  <textarea id="<?= e($edId) ?>" name="<?= e($edName) ?>" class="form-control" rows="8"><?= e($edVal) ?></textarea>
  <div class="bb-editor-preview d-none"></div>
  <div class="bb-editor-footer">
    <span class="bb-editor-stats">lines: 0  words: 0  ready</span>
    <span>Markdown Supported</span>
  </div>
</div>

<?php if (!empty($kbArticles) || !empty($predefined)): ?>
  <div class="d-flex flex-wrap gap-3 mt-2 small align-items-center">
    <?php if (!empty($kbArticles)): ?>
      <div class="d-flex align-items-center gap-1">
        <i class="bi bi-book text-primary"></i>
        <select class="form-select form-select-sm" style="width:auto;" onchange="if(this.value){ const t=document.getElementById('<?= e($edId) ?>'); t.value += (t.value?'\n':'') + this.value; t.dispatchEvent(new Event('input')); this.selectedIndex=0; }">
          <option value="">Insert Knowledgebase Link...</option>
          <?php foreach ($kbArticles as $kb): ?>
            <option value="[<?= e($kb['title']) ?>](<?= e(app_url('kb/' . $kb['id'])) ?>)"><?= e($kb['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <?php if (!empty($predefined)): ?>
      <div class="d-flex align-items-center gap-1">
        <i class="bi bi-chat-dots text-primary"></i>
        <select class="form-select form-select-sm" style="width:auto;" onchange="if(this.value){ const t=document.getElementById('<?= e($edId) ?>'); t.value += (t.value?'\n':'') + this.value; t.dispatchEvent(new Event('input')); this.selectedIndex=0; }">
          <option value="">Insert Predefined Reply...</option>
          <?php foreach ($predefined as $pr): ?>
            <option value="<?= e($pr['reply']) ?>"><?= e($pr['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>
