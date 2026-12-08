<?php
class ControllerExtensionModuleSnowfall extends Controller {
	const VERSION = '1.8.1';

	private $error = array();

	private $toggles = array(
		'module_snowfall_status' => 1,
		'module_snowfall_snow_status' => 1,
		'module_snowfall_cursor_status' => 0,
		'module_snowfall_garland_status' => 0,
		'module_snowfall_tree_status' => 0,
		'module_snowfall_mobile_snow' => 1,
		'module_snowfall_mobile_cursor' => 1,
		'module_snowfall_mobile_garland' => 0,
		'module_snowfall_mobile_tree' => 0,
		'module_snowfall_reduced_motion' => 1,
		'module_snowfall_garland_sound' => 1,
		'module_snowfall_garland_keyboard' => 0,
		'module_snowfall_cursor_piles' => 1,
		'module_snowfall_cursor_touch' => 1,
		'module_snowfall_tree_glow' => 0,
		'module_snowfall_target_cards' => 1,
		'module_snowfall_target_header' => 0,
		'module_snowfall_target_footer' => 1
	);

	private $values = array(
		'module_snowfall_page_mode' => 'all',
		'module_snowfall_page_exclude' => "cart\ncheckout\ncompare",
		'module_snowfall_flake_count' => 140,
		'module_snowfall_shape' => 'flake',
		'module_snowfall_color' => '#FFFFFF',
		'module_snowfall_color_1' => '',
		'module_snowfall_color_2' => '',
		'module_snowfall_color_3' => '',
		'module_snowfall_color_4' => '',
		'module_snowfall_color_5' => '',
		'module_snowfall_color_6' => '',
		'module_snowfall_min_size' => 8,
		'module_snowfall_max_size' => 20,
		'module_snowfall_size_1' => 10,
		'module_snowfall_size_2' => 12,
		'module_snowfall_size_3' => 14,
		'module_snowfall_size_4' => 16,
		'module_snowfall_size_5' => 18,
		'module_snowfall_size_6' => 20,
		'module_snowfall_speed' => 70,
		'module_snowfall_wind' => 7,
		'module_snowfall_opacity' => 88,
		'module_snowfall_pile_depth' => 26,
		'module_snowfall_targets' => '',
		'module_snowfall_cursor_shape' => 'flake',
		'module_snowfall_cursor_color' => '',
		'module_snowfall_cursor_size' => 0,
		'module_snowfall_cursor_gap' => 40,
		'module_snowfall_cursor_life' => 1.8,
		'module_snowfall_cursor_max' => 60,
		'module_snowfall_garland_balls' => 'new',
		'module_snowfall_garland_volume' => 60,
		'module_snowfall_tree_position' => 'right',
		'module_snowfall_tree_scale' => 1,
		'module_snowfall_tree_offset_bottom' => 24,
		'module_snowfall_tree_offset_edge' => 24,
		'module_snowfall_tree_color' => '#379157',
		'module_snowfall_tree_crown' => '#D8E540',
		'module_snowfall_tree_speed' => 8
	);

	public function index() {
		$this->load->language('extension/module/snowfall');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$post = $this->request->post;

			unset($post['module_snowfall_preset']);

			$color = $this->normalizeColor(isset($post['module_snowfall_color']) ? $post['module_snowfall_color'] : '');

			if ($color) {
				$post['module_snowfall_color'] = $color;
			}

			for ($i = 1; $i <= 6; $i++) {
				$key = 'module_snowfall_color_' . $i;
				$flake_color = $this->normalizeColor(isset($post[$key]) ? $post[$key] : '');

				$post[$key] = $flake_color ? $flake_color : '';
			}

			foreach (array('module_snowfall_cursor_color', 'module_snowfall_tree_color', 'module_snowfall_tree_crown') as $key) {
				$value = $this->normalizeColor(isset($post[$key]) ? $post[$key] : '');

				if ($value) {
					$post[$key] = $value;
				}
			}

			foreach ($this->toggles as $key => $default) {
				$post[$key] = (isset($post[$key]) && (string)$post[$key] === '1') ? '1' : '0';
			}

			if (!isset($post['module_snowfall_store']) || !is_array($post['module_snowfall_store'])) {
				$post['module_snowfall_store'] = array(0);
			}

			$post['module_snowfall_store'] = array_values(array_unique(array_map('intval', $post['module_snowfall_store'])));

			$post['module_snowfall_page_exclude'] = isset($post['module_snowfall_page_exclude']) ? trim((string)$post['module_snowfall_page_exclude']) : '';

			$this->model_setting_setting->editSetting('module_snowfall', $post);

			$this->ensureEvents();

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true));
		}

		$data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';

					foreach (array('page_mode', 'page_exclude', 'store', 'flake_count', 'shape', 'flake_size', 'min_size', 'max_size', 'speed', 'wind', 'opacity', 'pile_depth', 'color', 'flake_color', 'targets', 'cursor_shape', 'cursor_color', 'cursor_size', 'cursor_gap', 'cursor_life', 'cursor_max', 'garland_balls', 'garland_volume', 'tree_position', 'tree_scale', 'tree_offset', 'tree_color', 'tree_crown', 'tree_speed') as $key) {
			$data['error_' . $key] = isset($this->error[$key]) ? $this->error[$key] : '';
		}

		foreach ($this->toggles as $key => $default) {
			$data[$key] = $this->value($key, $default);
		}

		foreach ($this->values as $key => $default) {
			$data[$key] = $this->value($key, $default);
		}

		$data['module_snowfall_store'] = $this->value('module_snowfall_store', array(0));

		if (!is_array($data['module_snowfall_store'])) {
			$data['module_snowfall_store'] = array(0);
		}

		$data['module_snowfall_tree_scale'] = (string)$this->value('module_snowfall_tree_scale', 1);

		$data['tree_scales'] = array(
			'1' => $this->language->get('text_tree_scale_one'),
			'1.25' => $this->language->get('text_tree_scale_125'),
			'1.5' => $this->language->get('text_tree_scale_15'),
			'2' => $this->language->get('text_tree_scale_two'),
			'2.5' => $this->language->get('text_tree_scale_25')
		);

		$this->load->model('setting/store');

		$data['store_list'] = array(array('store_id' => 0, 'name' => $this->config->get('config_name')));

		foreach ($this->model_setting_store->getStores() as $store) {
			$data['store_list'][] = array('store_id' => $store['store_id'], 'name' => $store['name']);
		}

		$data['snowflake_sizes'] = array();

		for ($i = 1; $i <= 6; $i++) {
			$data['snowflake_sizes'][] = array(
				'index' => $i,
				'name' => sprintf($this->language->get('text_flake'), $i),
				'size' => $data['module_snowfall_size_' . $i],
				'color' => $data['module_snowfall_color_' . $i]
			);
		}

		if (!empty($this->request->server['HTTPS']) && defined('HTTPS_CATALOG')) {
			$catalog_url = rtrim(HTTPS_CATALOG, '/') . '/';
		} elseif (defined('HTTP_CATALOG')) {
			$catalog_url = rtrim(HTTP_CATALOG, '/') . '/';
		} else {
			$catalog_url = '../';
		}

		$garland_sound = 'catalog/view/javascript/snowfall/garland/audio/sound1.mp3';
		$data['garland_sound'] = is_file(DIR_APPLICATION . '../' . $garland_sound) ? $catalog_url . $garland_sound : '';

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/module/snowfall', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['action'] = $this->url->link('extension/module/snowfall', 'user_token=' . $this->session->data['user_token'], true);
		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);

		$data['vita_css'] = is_file(DIR_APPLICATION . 'view/stylesheet/vita_theme.css');

		if ($data['vita_css']) {
			$this->document->addStyle('view/stylesheet/vita_theme.css');
		}

		$this->document->addStyle('view/stylesheet/snowfall.css?v=' . self::VERSION);

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/module/snowfall', $data));
	}

	public function install() {
		$this->ensureEvents();
	}

	private function ensureEvents() {
		$this->load->model('setting/event');

		foreach (array('module_snowfall', 'module_snowfall_garland', 'module_snowfall_tree') as $code) {
			$this->model_setting_event->deleteEventByCode($code);
		}

		$this->model_setting_event->addEvent('module_snowfall', 'catalog/view/common/footer/after', 'extension/module/snowfall/output');
		$this->model_setting_event->addEvent('module_snowfall_garland', 'catalog/view/common/header/after', 'extension/module/snowfall/garland');
	}

	public function uninstall() {
		$this->load->model('setting/event');
		$this->load->model('setting/setting');

		foreach (array('module_snowfall', 'module_snowfall_garland', 'module_snowfall_tree') as $code) {
			$this->model_setting_event->deleteEventByCode($code);
		}

		$this->model_setting_setting->deleteSetting('module_snowfall');
	}

	private function value($key, $default) {
		if (isset($this->request->post[$key])) {
			return $this->request->post[$key];
		}

		$value = $this->config->get($key);

		return $value === null ? $default : $value;
	}

	private function normalizeColor($color) {
		$hex = preg_replace('/[^0-9a-f]/i', '', (string)$color);

		if (strlen($hex) == 3) {
			$hex = strtoupper($hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2]);
		} elseif (strlen($hex) == 6) {
			$hex = strtoupper($hex);
		} else {
			return '';
		}

		return '#' . $hex;
	}

	private function toggle($key, $default) {
		$value = isset($this->request->post[$key]) ? (string)$this->request->post[$key] : '0';

		return in_array($value, array('0', '1'), true) ? $value : null;
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/module/snowfall')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		$states = array();

		foreach ($this->toggles as $key => $default) {
			$states[$key] = $this->toggle($key, $default);

			if ($states[$key] === null) {
				$this->error['warning'] = $this->language->get('error_status');
			}
		}

		$page_mode = isset($this->request->post['module_snowfall_page_mode']) ? (string)$this->request->post['module_snowfall_page_mode'] : 'all';

		if (!in_array($page_mode, array('all', 'home', 'except'), true)) {
			$this->error['page_mode'] = $this->language->get('error_page_mode');
		}

		$page_exclude = isset($this->request->post['module_snowfall_page_exclude']) ? (string)$this->request->post['module_snowfall_page_exclude'] : '';

		if (utf8_strlen($page_exclude) > 1000) {
			$this->error['page_exclude'] = $this->language->get('error_page_exclude');
		}

		$stores = isset($this->request->post['module_snowfall_store']) ? $this->request->post['module_snowfall_store'] : array(0);

		if (!is_array($stores)) {
			$this->error['store'] = $this->language->get('error_store');
		} else {
			$this->load->model('setting/store');

			$allowed = array(0);

			foreach ($this->model_setting_store->getStores() as $store) {
				$allowed[] = (int)$store['store_id'];
			}

			foreach ($stores as $store_id) {
				if (!in_array((int)$store_id, $allowed, true)) {
					$this->error['store'] = $this->language->get('error_store');
				}
			}
		}

		if ($states['module_snowfall_snow_status'] === '1') {
			$this->validateSnow();
		}

		if ($states['module_snowfall_cursor_status'] === '1') {
			$this->validateCursor();
		}

		if ($states['module_snowfall_garland_status'] === '1') {
			$this->validateGarland();
		}

		if ($states['module_snowfall_tree_status'] === '1') {
			$this->validateTree();
		}

		return !$this->error;
	}

	protected function validateSnow() {
		$flake_count = isset($this->request->post['module_snowfall_flake_count']) ? (int)$this->request->post['module_snowfall_flake_count'] : 0;

		if ($flake_count < 1 || $flake_count > 500) {
			$this->error['flake_count'] = $this->language->get('error_flake_count');
		}

		$shape = isset($this->request->post['module_snowfall_shape']) ? (string)$this->request->post['module_snowfall_shape'] : '';

		if (!in_array($shape, array('flake', 'dot'), true)) {
			$this->error['shape'] = $this->language->get('error_shape');
		}

		$min_size = isset($this->request->post['module_snowfall_min_size']) ? (float)$this->request->post['module_snowfall_min_size'] : 0;
		$max_size = isset($this->request->post['module_snowfall_max_size']) ? (float)$this->request->post['module_snowfall_max_size'] : 0;

		if ($min_size < 1 || $min_size > 48) {
			$this->error['min_size'] = $this->language->get('error_min_size');
		}

		if ($max_size < $min_size || $max_size > 48) {
			$this->error['max_size'] = $this->language->get('error_max_size');
		}

		if ($shape === 'flake') {
			for ($i = 1; $i <= 6; $i++) {
				$size = isset($this->request->post['module_snowfall_size_' . $i]) ? (float)$this->request->post['module_snowfall_size_' . $i] : 0;

				if ($size < 6 || $size > 48) {
					$this->error['flake_size'] = $this->language->get('error_flake_size');

					break;
				}
			}
		}

		$speed = isset($this->request->post['module_snowfall_speed']) ? (float)$this->request->post['module_snowfall_speed'] : 0;

		if ($speed < 10 || $speed > 200) {
			$this->error['speed'] = $this->language->get('error_speed');
		}

		$wind = isset($this->request->post['module_snowfall_wind']) ? (float)$this->request->post['module_snowfall_wind'] : 0;

		if ($wind < -100 || $wind > 100) {
			$this->error['wind'] = $this->language->get('error_wind');
		}

		$opacity = isset($this->request->post['module_snowfall_opacity']) ? (float)$this->request->post['module_snowfall_opacity'] : 0;

		if ($opacity < 20 || $opacity > 100) {
			$this->error['opacity'] = $this->language->get('error_opacity');
		}

		$pile_depth = isset($this->request->post['module_snowfall_pile_depth']) ? (int)$this->request->post['module_snowfall_pile_depth'] : 0;

		if ($pile_depth < 0 || $pile_depth > 100) {
			$this->error['pile_depth'] = $this->language->get('error_pile_depth');
		}

		$color = isset($this->request->post['module_snowfall_color']) ? (string)$this->request->post['module_snowfall_color'] : '';

		if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color)) {
			$this->error['color'] = $this->language->get('error_color');
		}

		for ($i = 1; $i <= 6; $i++) {
			$flake_color = isset($this->request->post['module_snowfall_color_' . $i]) ? trim((string)$this->request->post['module_snowfall_color_' . $i]) : '';

			if ($flake_color !== '' && !preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $flake_color)) {
				$this->error['flake_color'] = $this->language->get('error_flake_color');

				break;
			}
		}

		$targets = isset($this->request->post['module_snowfall_targets']) ? (string)$this->request->post['module_snowfall_targets'] : '';

		if (utf8_strlen($targets) > 255) {
			$this->error['targets'] = $this->language->get('error_targets');
		}

		return !$this->error;
	}

	protected function validateCursor() {
		$shape = isset($this->request->post['module_snowfall_cursor_shape']) ? (string)$this->request->post['module_snowfall_cursor_shape'] : '';

		if (!in_array($shape, array('flake', 'dot', 'star'), true)) {
			$this->error['cursor_shape'] = $this->language->get('error_cursor_shape');
		}

		$color = isset($this->request->post['module_snowfall_cursor_color']) ? trim((string)$this->request->post['module_snowfall_cursor_color']) : '';

		if ($color !== '' && !preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color)) {
			$this->error['cursor_color'] = $this->language->get('error_cursor_color');
		}

		$size = isset($this->request->post['module_snowfall_cursor_size']) ? (float)$this->request->post['module_snowfall_cursor_size'] : 0;

		if ($size < 0 || $size > 48) {
			$this->error['cursor_size'] = $this->language->get('error_cursor_size');
		}

		$gap = isset($this->request->post['module_snowfall_cursor_gap']) ? (int)$this->request->post['module_snowfall_cursor_gap'] : 0;

		if ($gap < 10 || $gap > 200) {
			$this->error['cursor_gap'] = $this->language->get('error_cursor_gap');
		}

		$life = isset($this->request->post['module_snowfall_cursor_life']) ? (float)$this->request->post['module_snowfall_cursor_life'] : 0;

		if ($life < 0.5 || $life > 5) {
			$this->error['cursor_life'] = $this->language->get('error_cursor_life');
		}

		$max = isset($this->request->post['module_snowfall_cursor_max']) ? (int)$this->request->post['module_snowfall_cursor_max'] : 0;

		if ($max < 10 || $max > 200) {
			$this->error['cursor_max'] = $this->language->get('error_cursor_max');
		}

		return !$this->error;
	}

	protected function validateGarland() {
		$balls = isset($this->request->post['module_snowfall_garland_balls']) ? (string)$this->request->post['module_snowfall_garland_balls'] : 'new';

		if (!in_array($balls, array('new', 'classic'), true)) {
			$this->error['garland_balls'] = $this->language->get('error_garland_balls');
		}

		$volume = isset($this->request->post['module_snowfall_garland_volume']) ? (int)$this->request->post['module_snowfall_garland_volume'] : 0;

		if ($volume < 0 || $volume > 100) {
			$this->error['garland_volume'] = $this->language->get('error_garland_volume');
		}

		return !$this->error;
	}

	protected function validateTree() {
		$position = isset($this->request->post['module_snowfall_tree_position']) ? (string)$this->request->post['module_snowfall_tree_position'] : '';

		if (!in_array($position, array('left', 'right'), true)) {
			$this->error['tree_position'] = $this->language->get('error_tree_position');
		}

		$scale = isset($this->request->post['module_snowfall_tree_scale']) ? (float)$this->request->post['module_snowfall_tree_scale'] : 0;

		if (!in_array($scale, array(1.0, 1.25, 1.5, 2.0, 2.5), true)) {
			$this->error['tree_scale'] = $this->language->get('error_tree_scale');
		}

		foreach (array('module_snowfall_tree_offset_bottom', 'module_snowfall_tree_offset_edge') as $key) {
			$offset = isset($this->request->post[$key]) ? (int)$this->request->post[$key] : 0;

			if ($offset < 0 || $offset > 400) {
				$this->error['tree_offset'] = $this->language->get('error_tree_offset');
			}
		}

		foreach (array('module_snowfall_tree_color' => 'tree_color', 'module_snowfall_tree_crown' => 'tree_crown') as $key => $error) {
			$color = isset($this->request->post[$key]) ? (string)$this->request->post[$key] : '';

			if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color)) {
				$this->error[$error] = $this->language->get($error == 'tree_color' ? 'error_tree_color' : 'error_tree_crown');
			}
		}

		$speed = isset($this->request->post['module_snowfall_tree_speed']) ? (float)$this->request->post['module_snowfall_tree_speed'] : 0;

		if ($speed < 4 || $speed > 20) {
			$this->error['tree_speed'] = $this->language->get('error_tree_speed');
		}

		return !$this->error;
	}
}
