<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php init_head(); ?>

<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-8 col-md-offset-2">

        <div class="panel_s">
          <div class="panel-body">

            <h4 class="no-margin-top"><?php echo _l('orion_logger_settings'); ?></h4>
            <hr />

            <?php echo form_open(admin_url('orion_logger/settings')); ?>

            <!-- ── Connection ───────────────────────────────── -->
            <h5 class="bold"><?php echo _l('orion_logger_connection'); ?></h5>

            <div class="form-group">
              <label for="orion_logger_base_url">
                <?php echo _l('orion_logger_base_url'); ?>
              </label>
              <input
                type="url"
                class="form-control"
                id="orion_logger_base_url"
                name="orion_logger_base_url"
                value="<?php echo htmlspecialchars(get_option('orion_logger_base_url')); ?>"
                placeholder="https://orion.example.com"
              />
              <small class="text-muted"><?php echo _l('orion_logger_base_url_desc'); ?></small>
            </div>

            <div class="form-group">
              <label for="orion_logger_api_key">
                <?php echo _l('orion_logger_api_key'); ?>
              </label>
              <input
                type="password"
                class="form-control"
                id="orion_logger_api_key"
                name="orion_logger_api_key"
                value="<?php echo htmlspecialchars(get_option('orion_logger_api_key')); ?>"
                placeholder="your-log-api-key"
              />
              <small class="text-muted"><?php echo _l('orion_logger_api_key_desc'); ?></small>
            </div>

            <div class="form-group">
              <label for="orion_logger_environment">
                <?php echo _l('orion_logger_environment'); ?>
              </label>
              <input
                type="text"
                class="form-control"
                id="orion_logger_environment"
                name="orion_logger_environment"
                value="<?php echo htmlspecialchars(get_option('orion_logger_environment') ?: 'production'); ?>"
              />
              <small class="text-muted"><?php echo _l('orion_logger_environment_desc'); ?></small>
            </div>

            <hr />

            <!-- ── Behavior ─────────────────────────────────── -->
            <h5 class="bold"><?php echo _l('orion_logger_behavior'); ?></h5>

            <div class="form-group">
              <label for="orion_logger_min_level">
                <?php echo _l('orion_logger_min_level'); ?>
              </label>
              <?php
              $currentLevel = get_option('orion_logger_min_level') ?: 'Warning';
              $levels = ['Debug', 'Information', 'Warning', 'Error', 'Critical'];
              ?>
              <select class="form-control" id="orion_logger_min_level" name="orion_logger_min_level">
                <?php foreach ($levels as $lvl): ?>
                  <option value="<?php echo $lvl; ?>" <?php echo $currentLevel === $lvl ? 'selected' : ''; ?>>
                    <?php echo $lvl; ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="text-muted"><?php echo _l('orion_logger_min_level_desc'); ?></small>
            </div>

            <div class="form-group">
              <div class="checkbox checkbox-primary">
                <input
                  type="checkbox"
                  id="orion_logger_capture_errors"
                  name="orion_logger_capture_errors"
                  value="1"
                  <?php echo get_option('orion_logger_capture_errors') == '1' ? 'checked' : ''; ?>
                />
                <label for="orion_logger_capture_errors">
                  <?php echo _l('orion_logger_capture_errors'); ?>
                </label>
              </div>
              <small class="text-muted"><?php echo _l('orion_logger_capture_errors_desc'); ?></small>
            </div>

            <div class="form-group">
              <div class="checkbox checkbox-primary">
                <input
                  type="checkbox"
                  id="orion_logger_capture_hooks"
                  name="orion_logger_capture_hooks"
                  value="1"
                  <?php echo get_option('orion_logger_capture_hooks') == '1' ? 'checked' : ''; ?>
                />
                <label for="orion_logger_capture_hooks">
                  <?php echo _l('orion_logger_capture_hooks'); ?>
                </label>
              </div>
              <small class="text-muted"><?php echo _l('orion_logger_capture_hooks_desc'); ?></small>
            </div>

            <hr />

            <!-- ── Actions ──────────────────────────────────── -->
            <div class="flex-row mbot15">
              <button type="submit" class="btn btn-primary">
                <?php echo _l('orion_logger_save'); ?>
              </button>
              <button
                type="button"
                class="btn btn-default mleft10"
                id="orion_test_btn"
              >
                <?php echo _l('orion_logger_send_test'); ?>
              </button>
              <span id="orion_test_result" class="mleft10" style="display:none;"></span>
            </div>

            <?php echo form_close(); ?>

          </div><!-- /.panel-body -->
        </div><!-- /.panel_s -->

      </div><!-- /.col -->
    </div><!-- /.row -->
  </div><!-- /.content -->
</div><!-- /#wrapper -->

<script>
(function () {
  document.getElementById('orion_test_btn').addEventListener('click', function () {
    var btn    = this;
    var result = document.getElementById('orion_test_result');
    btn.disabled = true;
    result.style.display = 'none';

    fetch('<?php echo admin_url('orion_logger/test'); ?>', {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        result.style.display = 'inline';
        if (data.success) {
          result.className = 'text-success mleft10';
          result.textContent = '<?php echo _l('orion_logger_test_success'); ?>';
        } else {
          result.className = 'text-danger mleft10';
          result.textContent = '<?php echo _l('orion_logger_test_failed'); ?>';
        }
      })
      .catch(function () {
        result.style.display = 'inline';
        result.className = 'text-danger mleft10';
        result.textContent = '<?php echo _l('orion_logger_test_failed'); ?>';
      })
      .finally(function () { btn.disabled = false; });
  });
})();
</script>

<?php init_tail(); ?>
