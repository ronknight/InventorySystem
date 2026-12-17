<?php
/**
 * The permission checkbox table for groups/create and groups/edit.
 * Replaces the 36 hand-written rows in the CI3 views; the rows come from Model_groups::PERMISSION_TABLE.
 * Expects: $checked (array of permission keys to tick).
 */
use App\Models\Model_groups;

$checked = $checked ?? [];
?>
<table class="table table-responsive">
  <thead>
    <tr>
      <th></th>
      <th>Create</th>
      <th>Update</th>
      <th>View</th>
      <th>Delete</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach (Model_groups::PERMISSION_TABLE as $label => $keys): ?>
      <tr>
        <td><?= esc($label) ?></td>
        <?php foreach ($keys as $key): ?>
          <td>
            <?php if ($key !== null): ?>
              <input type="checkbox" name="permission[]" value="<?= esc($key, 'attr') ?>" class="minimal"
                     aria-label="<?= esc($key, 'attr') ?>"<?= in_array($key, $checked, true) ? ' checked' : '' ?>>
            <?php endif; ?>
          </td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
