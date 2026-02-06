<?php
/**
 * Plugin Name: Bayiler
 * Description: Türkiye haritası üzerinden bayileri yönetin ve ön yüzde gösterin.
 * Version: 1.0.0
 * Author: Ahmet Burak Çaylak
 */

if (!defined('ABSPATH')) {
    exit;
}

class Bayiler_Plugin {
    const OPTION_KEY = 'bayiler_settings';

    private $cities = [];

    public function __construct() {
        $this->cities = $this->get_cities();
        add_action('init', [$this, 'load_textdomain']);
        add_action('admin_menu', [$this, 'register_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_shortcode('bayiler_map', [$this, 'render_shortcode']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_public_assets']);
    }

    public function load_textdomain() {
        load_plugin_textdomain('bayiler', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }

    public function register_admin_menu() {
        add_menu_page(
            'Bayiler',
            'Bayiler',
            'manage_options',
            'bayiler',
            [$this, 'render_admin_page'],
            'dashicons-location',
            1
        );
    }

    public function enqueue_admin_assets($hook) {
        if ($hook !== 'toplevel_page_bayiler') {
            return;
        }
        wp_enqueue_style('bayiler-admin', plugin_dir_url(__FILE__) . 'assets/admin.css', [], '1.0.0');
        wp_enqueue_script('bayiler-admin', plugin_dir_url(__FILE__) . 'assets/admin.js', [], '1.0.0', true);
        wp_localize_script('bayiler-admin', 'bayilerAdmin', [
            'cities' => $this->cities,
        ]);
    }

    public function enqueue_public_assets() {
        wp_enqueue_style('bayiler-public', plugin_dir_url(__FILE__) . 'assets/public.css', [], '1.0.0');
        wp_enqueue_script('bayiler-public', plugin_dir_url(__FILE__) . 'assets/public.js', [], '1.0.0', true);
        wp_localize_script('bayiler-public', 'bayilerPublic', [
            'strings' => [
                'select_city' => __('Bir il seçin', 'bayiler'),
                'dealers_found' => __('bayi bulundu', 'bayiler'),
                'no_dealer' => __('Bu ilde bayi bulunamadı', 'bayiler'),
                'search_placeholder' => __('Bayi ara (firma, ilçe, adres)', 'bayiler'),
            ],
        ]);
    }

    private function get_settings() {
        $defaults = [
            'svg' => '',
            'dealers' => [],
        ];
        $settings = get_option(self::OPTION_KEY, []);
        if (!is_array($settings)) {
            $settings = [];
        }
        return array_merge($defaults, $settings);
    }

    private function save_settings($settings) {
        update_option(self::OPTION_KEY, $settings);
    }

    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (isset($_POST['bayiler_nonce']) && check_admin_referer('bayiler_save', 'bayiler_nonce')) {
            $svg = isset($_POST['bayiler_svg']) ? $this->sanitize_svg(wp_unslash($_POST['bayiler_svg'])) : '';
            $dealers = isset($_POST['bayiler']['dealers']) ? $this->sanitize_dealers($_POST['bayiler']['dealers']) : [];
            $this->save_settings([
                'svg' => $svg,
                'dealers' => $dealers,
            ]);
            echo '<div class="updated"><p>' . esc_html(__('Kaydedildi.', 'bayiler')) . '</p></div>';
        }

        $settings = $this->get_settings();
        ?>
        <div class="wrap bayiler-admin">
            <h1>Bayiler</h1>

            <form method="post">
                <?php wp_nonce_field('bayiler_save', 'bayiler_nonce'); ?>

                <h2><?php echo esc_html(__('Türkiye Haritası (SVG)', 'bayiler')); ?></h2>
                <p><?php echo esc_html(__('SVG içeriğini buraya yapıştırın (inline SVG).', 'bayiler')); ?></p>
                <textarea name="bayiler_svg" class="bayiler-svg" rows="10"><?php echo esc_textarea($settings['svg']); ?></textarea>

            <div class="bayiler-map-preview">
                <?php echo $this->render_svg($settings['svg']); ?>
            </div>

                <h2><?php echo esc_html(__('Bayi Listesi', 'bayiler')); ?></h2>
                <p><?php echo esc_html(__('İl seçip bayi ekleyin. Her il için birden fazla bayi ekleyebilirsiniz.', 'bayiler')); ?></p>

                <div class="bayiler-cities">
                    <?php foreach ($this->cities as $city): ?>
                        <?php
                        $slug = $city['slug'];
                        $dealers = isset($settings['dealers'][$slug]) ? $settings['dealers'][$slug] : [];
                        ?>
                        <details class="bayiler-city">
                            <summary>
                                <span><?php echo esc_html($city['name']); ?></span>
                                <button type="button" class="button add-dealer" data-city="<?php echo esc_attr($slug); ?>">
                                    <?php echo esc_html(__('Bayi Ekle', 'bayiler')); ?>
                                </button>
                            </summary>

                            <div class="bayiler-dealers" data-city="<?php echo esc_attr($slug); ?>">
                                <?php foreach ($dealers as $index => $dealer): ?>
                                    <?php echo $this->render_dealer_row($slug, $index, $dealer); ?>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>

                <p>
                    <button type="submit" class="button button-primary"><?php echo esc_html(__('Kaydet', 'bayiler')); ?></button>
                </p>
            </form>
        </div>

        <template id="bayiler-dealer-template">
            <?php echo $this->render_dealer_row('__CITY__', '__INDEX__', []); ?>
        </template>
        <?php
    }

    private function render_dealer_row($city_slug, $index, $dealer) {
        $company = isset($dealer['company']) ? $dealer['company'] : '';
        $person = isset($dealer['person']) ? $dealer['person'] : '';
        $address = isset($dealer['address']) ? $dealer['address'] : '';
        $phone = isset($dealer['phone']) ? $dealer['phone'] : '';

        ob_start();
        ?>
        <div class="bayiler-dealer">
            <div class="bayiler-field">
                <label><?php echo esc_html(__('Firma', 'bayiler')); ?></label>
                <input type="text" name="bayiler[dealers][<?php echo esc_attr($city_slug); ?>][<?php echo esc_attr($index); ?>][company]" value="<?php echo esc_attr($company); ?>">
            </div>
            <div class="bayiler-field">
                <label><?php echo esc_html(__('Yetkili', 'bayiler')); ?></label>
                <input type="text" name="bayiler[dealers][<?php echo esc_attr($city_slug); ?>][<?php echo esc_attr($index); ?>][person]" value="<?php echo esc_attr($person); ?>">
            </div>
            <div class="bayiler-field">
                <label><?php echo esc_html(__('Adres', 'bayiler')); ?></label>
                <textarea name="bayiler[dealers][<?php echo esc_attr($city_slug); ?>][<?php echo esc_attr($index); ?>][address]" rows="2"><?php echo esc_textarea($address); ?></textarea>
            </div>
            <div class="bayiler-field">
                <label><?php echo esc_html(__('Telefon', 'bayiler')); ?></label>
                <input type="text" name="bayiler[dealers][<?php echo esc_attr($city_slug); ?>][<?php echo esc_attr($index); ?>][phone]" value="<?php echo esc_attr($phone); ?>">
            </div>
            <button type="button" class="button remove-dealer"><?php echo esc_html(__('Sil', 'bayiler')); ?></button>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_shortcode() {
        $settings = $this->get_settings();
        $svg = $this->render_svg($settings['svg']);
        $dealers = $settings['dealers'];

        ob_start();
        ?>
        <div class="bayi-block" data-bayiler>
            <div class="turkiye-map-wrap">
                <div class="turkiye-map" data-bayiler-map>
                    <?php echo $svg; ?>
                </div>
                <div class="map-label" data-bayiler-label><?php echo esc_html(__('Bir il seçin', 'bayiler')); ?></div>
            </div>

            <div class="bayi-results">
                <h3 data-bayiler-selected><?php echo esc_html(__('Bir il seçin', 'bayiler')); ?></h3>
                <p data-bayiler-count data-bayiler-count-animated></p>
                <div class="bayi-filter">
                    <input type="text" data-bayiler-search placeholder="<?php echo esc_attr(__('Bayi ara (firma, ilçe, adres)', 'bayiler')); ?>" />
                </div>

                <ul class="bayi-list" data-bayiler-list>
                    <?php foreach ($dealers as $city_slug => $items): ?>
                        <?php foreach ($items as $item): ?>
                            <?php
                            $maps_url = '';
                            if (!empty($item['address'])) {
                                $maps_url = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($item['address']);
                            }
                            ?>
                            <li data-il="<?php echo esc_attr($city_slug); ?>">
                                <?php if (!empty($item['company'])): ?>
                                    <strong><?php echo esc_html($item['company']); ?></strong><br>
                                <?php endif; ?>
                                <?php if (!empty($item['person'])): ?>
                                    <?php echo esc_html($item['person']); ?><br>
                                <?php endif; ?>
                                <?php if (!empty($item['address'])): ?>
                                    <?php echo esc_html(__('Adres', 'bayiler')); ?>: <?php echo esc_html($item['address']); ?><br>
                                <?php endif; ?>
                                <?php if (!empty($item['phone'])): ?>
                                    <?php echo esc_html(__('Telefon', 'bayiler')); ?>: <?php echo esc_html($item['phone']); ?>
                                <?php endif; ?>
                                <?php if (!empty($maps_url)): ?>
                                    <br><a class="bayi-route" href="<?php echo esc_url($maps_url); ?>" target="_blank" rel="noopener"><?php echo esc_html(__('Yol Tarifi', 'bayiler')); ?></a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function sanitize_dealers($dealers) {
        $clean = [];
        if (!is_array($dealers)) {
            return $clean;
        }
        foreach ($dealers as $city_slug => $items) {
            if (!is_array($items)) {
                continue;
            }
            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $company = isset($item['company']) ? sanitize_text_field($item['company']) : '';
                $person = isset($item['person']) ? sanitize_text_field($item['person']) : '';
                $address = isset($item['address']) ? sanitize_textarea_field($item['address']) : '';
                $phone = isset($item['phone']) ? sanitize_text_field($item['phone']) : '';
                if ($company === '' && $person === '' && $address === '' && $phone === '') {
                    continue;
                }
                $clean[$city_slug][] = [
                    'company' => $company,
                    'person' => $person,
                    'address' => $address,
                    'phone' => $phone,
                ];
            }
        }
        return $clean;
    }

    private function render_svg($svg) {
        if (empty($svg)) {
            return '<div class="bayiler-empty">' . esc_html(__('SVG henüz eklenmedi.', 'bayiler')) . '</div>';
        }
        return $this->sanitize_svg($svg);
    }

    private function sanitize_svg($svg) {
        $allowed_tags = [
            'svg' => [
                'xmlns' => true,
                'viewBox' => true,
                'viewbox' => true,
                'width' => true,
                'height' => true,
                'fill' => true,
                'stroke' => true,
                'stroke-width' => true,
                'stroke-linecap' => true,
                'stroke-linejoin' => true,
                'baseprofile' => true,
                'version' => true,
                'class' => true,
                'id' => true,
            ],
            'g' => ['id' => true, 'class' => true],
            'path' => ['d' => true, 'id' => true, 'name' => true, 'class' => true],
            'circle' => ['cx' => true, 'cy' => true, 'r' => true, 'id' => true, 'class' => true],
        ];
        return wp_kses($svg, $allowed_tags);
    }

    private function get_cities() {
        return [
            ['slug' => 'adana', 'name' => 'Adana'],
            ['slug' => 'adiyaman', 'name' => 'Adıyaman'],
            ['slug' => 'afyonkarahisar', 'name' => 'Afyonkarahisar'],
            ['slug' => 'agri', 'name' => 'Ağrı'],
            ['slug' => 'amasya', 'name' => 'Amasya'],
            ['slug' => 'ankara', 'name' => 'Ankara'],
            ['slug' => 'antalya', 'name' => 'Antalya'],
            ['slug' => 'artvin', 'name' => 'Artvin'],
            ['slug' => 'aydin', 'name' => 'Aydın'],
            ['slug' => 'balikesir', 'name' => 'Balıkesir'],
            ['slug' => 'bilecik', 'name' => 'Bilecik'],
            ['slug' => 'bingol', 'name' => 'Bingöl'],
            ['slug' => 'bitlis', 'name' => 'Bitlis'],
            ['slug' => 'bolu', 'name' => 'Bolu'],
            ['slug' => 'burdur', 'name' => 'Burdur'],
            ['slug' => 'bursa', 'name' => 'Bursa'],
            ['slug' => 'canakkale', 'name' => 'Çanakkale'],
            ['slug' => 'cankiri', 'name' => 'Çankırı'],
            ['slug' => 'corum', 'name' => 'Çorum'],
            ['slug' => 'denizli', 'name' => 'Denizli'],
            ['slug' => 'diyarbakir', 'name' => 'Diyarbakır'],
            ['slug' => 'edirne', 'name' => 'Edirne'],
            ['slug' => 'elazig', 'name' => 'Elazığ'],
            ['slug' => 'erzincan', 'name' => 'Erzincan'],
            ['slug' => 'erzurum', 'name' => 'Erzurum'],
            ['slug' => 'eskisehir', 'name' => 'Eskişehir'],
            ['slug' => 'gaziantep', 'name' => 'Gaziantep'],
            ['slug' => 'giresun', 'name' => 'Giresun'],
            ['slug' => 'gumushane', 'name' => 'Gümüşhane'],
            ['slug' => 'hakkari', 'name' => 'Hakkari'],
            ['slug' => 'hatay', 'name' => 'Hatay'],
            ['slug' => 'isparta', 'name' => 'Isparta'],
            ['slug' => 'mersin', 'name' => 'Mersin'],
            ['slug' => 'istanbul', 'name' => 'İstanbul'],
            ['slug' => 'izmir', 'name' => 'İzmir'],
            ['slug' => 'kars', 'name' => 'Kars'],
            ['slug' => 'kastamonu', 'name' => 'Kastamonu'],
            ['slug' => 'kayseri', 'name' => 'Kayseri'],
            ['slug' => 'kirklareli', 'name' => 'Kırklareli'],
            ['slug' => 'kirsehir', 'name' => 'Kırşehir'],
            ['slug' => 'kocaeli', 'name' => 'Kocaeli'],
            ['slug' => 'konya', 'name' => 'Konya'],
            ['slug' => 'kutahya', 'name' => 'Kütahya'],
            ['slug' => 'malatya', 'name' => 'Malatya'],
            ['slug' => 'manisa', 'name' => 'Manisa'],
            ['slug' => 'kahramanmaras', 'name' => 'Kahramanmaraş'],
            ['slug' => 'mardin', 'name' => 'Mardin'],
            ['slug' => 'mugla', 'name' => 'Muğla'],
            ['slug' => 'mus', 'name' => 'Muş'],
            ['slug' => 'nevsehir', 'name' => 'Nevşehir'],
            ['slug' => 'nigde', 'name' => 'Niğde'],
            ['slug' => 'ordu', 'name' => 'Ordu'],
            ['slug' => 'rize', 'name' => 'Rize'],
            ['slug' => 'samsun', 'name' => 'Samsun'],
            ['slug' => 'sakarya', 'name' => 'Sakarya'],
            ['slug' => 'siirt', 'name' => 'Siirt'],
            ['slug' => 'sinop', 'name' => 'Sinop'],
            ['slug' => 'sivas', 'name' => 'Sivas'],
            ['slug' => 'tekirdag', 'name' => 'Tekirdağ'],
            ['slug' => 'tokat', 'name' => 'Tokat'],
            ['slug' => 'trabzon', 'name' => 'Trabzon'],
            ['slug' => 'tunceli', 'name' => 'Tunceli'],
            ['slug' => 'sanliurfa', 'name' => 'Şanlıurfa'],
            ['slug' => 'usak', 'name' => 'Uşak'],
            ['slug' => 'van', 'name' => 'Van'],
            ['slug' => 'yozgat', 'name' => 'Yozgat'],
            ['slug' => 'zonguldak', 'name' => 'Zonguldak'],
            ['slug' => 'aksaray', 'name' => 'Aksaray'],
            ['slug' => 'bayburt', 'name' => 'Bayburt'],
            ['slug' => 'karaman', 'name' => 'Karaman'],
            ['slug' => 'kirikkale', 'name' => 'Kırıkkale'],
            ['slug' => 'batman', 'name' => 'Batman'],
            ['slug' => 'sirnak', 'name' => 'Şırnak'],
            ['slug' => 'bartin', 'name' => 'Bartın'],
            ['slug' => 'ardahan', 'name' => 'Ardahan'],
            ['slug' => 'igdir', 'name' => 'Iğdır'],
            ['slug' => 'yalova', 'name' => 'Yalova'],
            ['slug' => 'karabuk', 'name' => 'Karabük'],
            ['slug' => 'kilis', 'name' => 'Kilis'],
            ['slug' => 'osmaniye', 'name' => 'Osmaniye'],
            ['slug' => 'duzce', 'name' => 'Düzce'],
        ];
    }
}

new Bayiler_Plugin();
