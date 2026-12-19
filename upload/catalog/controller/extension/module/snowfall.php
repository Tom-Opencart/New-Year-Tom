<?php
class ControllerExtensionModuleSnowfall extends Controller {
	const VERSION = '1.8.7';

	private static $done = false;

	public function output(&$route = null, &$data = array(), &$output = null) {
		if ($route === null || self::$done || !$this->active()) {
			return;
		}

		self::$done = true;

		$base = $this->base();
		$html = $this->snow($base) . $this->tree() . $this->garland($base);

		if ($html === '') {
			return;
		}

		$output = (string)$output . $html;
	}

	private function base() {
		$server = !empty($this->request->server['HTTPS']) ? $this->config->get('config_ssl') : $this->config->get('config_url');
		$path = trim((string)parse_url((string)$server, PHP_URL_PATH), '/');

		return $path === '' ? '/' : '/' . $path . '/';
	}

	private function garland($base) {
		if (!$this->config->get('module_snowfall_garland_status')) {
			return '';
		}

		$stylesheet = DIR_APPLICATION . 'view/javascript/snowfall/garland/style.css';
		$script = DIR_APPLICATION . 'view/javascript/snowfall/garland/script.js';

		if (!is_file($stylesheet) || !is_file($script)) {
			return '';
		}

		$options = array(
			'base' => $base . 'catalog/view/javascript/snowfall/garland/',
			'volume' => max(0, min(100, (int)$this->config->get('module_snowfall_garland_volume'))) / 100,
			'balls' => $this->config->get('module_snowfall_garland_balls') === 'classic' ? 'classic' : 'new',
			'sound' => (bool)$this->config->get('module_snowfall_garland_sound'),
			'keyboard' => (bool)$this->config->get('module_snowfall_garland_keyboard'),
			'mobile' => (bool)$this->config->get('module_snowfall_mobile_garland'),
			'reducedMotion' => (bool)$this->config->get('module_snowfall_reduced_motion')
		);

		$config = json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		if ($config === false) {
			return '';
		}

		$css = str_replace('url(catalog/', 'url(' . $base . 'catalog/', (string)file_get_contents($stylesheet));

		return '<style type="text/css">' . $css . '</style>'
			. '<script type="text/javascript">' . file_get_contents($script)
			. "\nfunction snowfallGarland(){new NewYear(" . $config . ");}"
			. 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",snowfallGarland);}else{snowfallGarland();}</script>';
	}

	private function active() {
		if (!$this->config->get('module_snowfall_status')) {
			return false;
		}

		$stores = $this->config->get('module_snowfall_store');

		if (is_array($stores) && $stores) {
			$allowed = array_map('intval', $stores);

			if (!in_array((int)$this->config->get('config_store_id'), $allowed, true)) {
				return false;
			}
		}

		return $this->pageAllowed();
	}

	private function pageAllowed() {
		$mode = (string)$this->config->get('module_snowfall_page_mode');

		if ($mode === 'all') {
			return true;
		}

		$route = isset($this->request->get['route']) ? (string)$this->request->get['route'] : 'common/home';

		if ($mode === 'home') {
			return $route === 'common/home';
		}

		$route = strtolower(trim($route, " \t/"));
		$lines = preg_split('/\r\n|\r|\n/', (string)$this->config->get('module_snowfall_page_exclude'));

		foreach ($lines as $line) {
			$line = strtolower(trim($line, " \t/"));

			if ($line !== '' && ($route === $line || strpos($route, $line . '/') === 0)) {
				return false;
			}
		}

		return true;
	}

	private function snow($base) {
		$snow = (bool)$this->config->get('module_snowfall_snow_status');
		$cursor = (bool)$this->config->get('module_snowfall_cursor_status');

		if (!$snow && !$cursor) {
			return '';
		}

		$flakeCount = $snow ? (int)$this->config->get('module_snowfall_flake_count') : 0;

		if ($snow && $flakeCount < 1) {
			return '';
		}

		$speed = (float)$this->config->get('module_snowfall_speed');

		if ($speed < 10 || $speed > 200) {
			$speed = 70;
		}

		$opacity = (float)$this->config->get('module_snowfall_opacity');

		if ($opacity < 20 || $opacity > 100) {
			$opacity = 92;
		}

		$wind = (float)$this->config->get('module_snowfall_wind');

		if ($wind < -100 || $wind > 100) {
			$wind = 7;
		}

		$options = array(
			'targets' => $this->targets(),
			'flakeCount' => $flakeCount,
			'cursor' => $cursor,
			'color' => (string)$this->config->get('module_snowfall_color'),
			'minSize' => (float)$this->config->get('module_snowfall_min_size'),
			'maxSize' => (float)$this->config->get('module_snowfall_max_size'),
			'pileDepth' => (int)$this->config->get('module_snowfall_pile_depth'),
			'speed' => $speed,
			'wind' => $wind,
			'opacity' => $opacity / 100,
			'mobile' => (bool)$this->config->get('module_snowfall_mobile_snow'),
			'reducedMotion' => (bool)$this->config->get('module_snowfall_reduced_motion')
		);

		if ($this->config->get('module_snowfall_shape') == 'flake') {
			$options['images'] = array();
			$sizes = array();
			$colors = array();
			$defaultSizes = array(10, 12, 14, 16, 18, 20);

			for ($i = 1; $i <= 6; $i++) {
				$options['images'][] = $base . 'catalog/view/javascript/snowfall/snowflakes/snow-' . $i . '.svg';

				$size = (float)$this->config->get('module_snowfall_size_' . $i);

				if ($size < 6 || $size > 48) {
					$size = $defaultSizes[$i - 1];
				}

				$sizes[] = $size;

				$color = (string)$this->config->get('module_snowfall_color_' . $i);

				if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color)) {
					$color = $options['color'];
				}

				$colors[] = $color;
			}

			$options['sizes'] = $sizes;
			$options['colors'] = $colors;
		}

		if ($cursor) {
			$cursorColor = (string)$this->config->get('module_snowfall_cursor_color');

			if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $cursorColor)) {
				$cursorColor = '';
			}

			$cursorImages = array();

			for ($i = 1; $i <= 6; $i++) {
				$cursorImages[] = $base . 'catalog/view/javascript/snowfall/snowflakes/snow-' . $i . '.svg';
			}

			$options['cursorOptions'] = array(
				'images' => $cursorImages,
				'shape' => in_array($this->config->get('module_snowfall_cursor_shape'), array('flake', 'dot', 'star'), true) ? $this->config->get('module_snowfall_cursor_shape') : 'flake',
				'color' => $cursorColor,
				'size' => max(0, min(48, (float)$this->config->get('module_snowfall_cursor_size'))),
				'gap' => max(10, min(200, (int)$this->config->get('module_snowfall_cursor_gap'))),
				'life' => max(0.5, min(5, (float)$this->config->get('module_snowfall_cursor_life'))),
				'max' => max(10, min(200, (int)$this->config->get('module_snowfall_cursor_max'))),
				'piles' => (bool)$this->config->get('module_snowfall_cursor_piles'),
				'touch' => (bool)$this->config->get('module_snowfall_cursor_touch'),
				'mobile' => (bool)$this->config->get('module_snowfall_mobile_cursor')
			);
		}

		$config = json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		if ($config === false) {
			return '';
		}

		$script = $base . 'catalog/view/javascript/snowfall/snowfall.js?v=' . self::VERSION;

		return '<script src="' . $script . '" type="text/javascript"></script>'
			. '<script type="text/javascript">window.addEventListener("load", function () { new Snowfall(' . $config . '); });</script>';
	}

	private function targets() {
		$parts = array();

		if ($this->config->get('module_snowfall_target_cards')) {
			$parts[] = '.product-thumb';
		}

		if ($this->config->get('module_snowfall_target_header')) {
			$parts[] = 'header';
		}

		if ($this->config->get('module_snowfall_target_footer')) {
			$parts[] = 'footer';
		}

		$custom = trim((string)$this->config->get('module_snowfall_targets'));

		if ($custom !== '') {
			$parts[] = $custom;
		}

		return implode(', ', $parts);
	}

	private function tree() {
		if (!$this->config->get('module_snowfall_tree_status')) {
			return '';
		}

		$stylesheet = DIR_APPLICATION . 'view/javascript/snowfall/tree/tree.css';
		$markup = DIR_APPLICATION . 'view/javascript/snowfall/tree/tree.svg';

		if (!is_file($stylesheet) || !is_file($markup)) {
			return '';
		}

		$position = $this->config->get('module_snowfall_tree_position') == 'left' ? 'left' : 'right';
		$class = 'snowfall-tree snowfall-tree--' . $position;

		if ($this->config->get('module_snowfall_mobile_tree')) {
			$class .= ' snowfall-tree--mobile';
		}

		if ($this->config->get('module_snowfall_tree_glow')) {
			$class .= ' snowfall-tree--glow';
		}

		if (!$this->config->get('module_snowfall_reduced_motion')) {
			$class .= ' snowfall-tree--force';
		}

		$color = $this->hex('module_snowfall_tree_color', '#379157');
		$crown = $this->hex('module_snowfall_tree_crown', '#D8E540');
		$speed = (float)$this->config->get('module_snowfall_tree_speed');

		if ($speed < 4 || $speed > 20) {
			$speed = 8;
		}

		$style = '--snowfall-tree-bottom:' . $this->offset('module_snowfall_tree_offset_bottom')
			. 'px;--snowfall-tree-' . ($position === 'left' ? 'left' : 'right') . ':' . $this->offset('module_snowfall_tree_offset_edge')
			. 'px;--snowfall-tree-scale:' . $this->scale()
			. ';--snowfall-tree-speed:' . $speed . 's'
			. ';--snowfall-tree-green:' . $color
			. ';--snowfall-tree-gold:' . $crown;

		return '<style type="text/css">' . file_get_contents($stylesheet) . '</style>'
			. '<div class="' . $class . '" style="' . $style . '" aria-hidden="true">' . file_get_contents($markup) . '</div>';
	}

	private function offset($key) {
		$value = $this->config->get($key);

		return $value === null ? 90 : max(0, min(400, (int)$value));
	}

	private function scale() {
		$scale = (float)$this->config->get('module_snowfall_tree_scale');

		return in_array($scale, array(1.0, 1.25, 1.5, 2.0, 2.5), true) ? $scale : 1;
	}

	private function hex($key, $default) {
		$value = (string)$this->config->get($key);

		if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $value)) {
			return $default;
		}

		return strlen($value) == 4
			? '#' . $value[1] . $value[1] . $value[2] . $value[2] . $value[3] . $value[3]
			: $value;
	}
}
