<?php

use FriendsOfRedaxo\Jobs\Category;
use FriendsOfRedaxo\Jobs\Contact;
use FriendsOfRedaxo\Jobs\Job;

if (!function_exists('prepareText')) {
    /**
     * Replaces common text changes.
     * @param string $text Text in need of replacements
     * @return string Replaced text
     */
    function prepareText($text)
    {
        return str_replace('</li>', '</span></li>', str_replace('<li>', '<li><span>', str_replace('<ul>', '<ul class="bullets">', TobiasKrais\D2UHelper\FrontendHelper::prepareEditorField($text))));
    }
}

$url_namespace = TobiasKrais\D2UHelper\FrontendHelper::getUrlNamespace();
$url_id = TobiasKrais\D2UHelper\FrontendHelper::getUrlId();

$category_id = (int) 'REX_VALUE[1]';
$category = false;
if ($category_id > 0) { /** @phpstan-ignore-line */
    $category = new Category($category_id, rex_clang::getCurrentId());
} else {
    if (filter_input(INPUT_GET, 'job_category_id', FILTER_VALIDATE_INT, ['options' => ['default' => 0]]) > 0 || 'job_category_id' === $url_namespace) {
        $category_id = (int) filter_input(INPUT_GET, 'job_category_id', FILTER_VALIDATE_INT);
        if (\rex_addon::get('url')->isAvailable() && $url_id > 0) {
            $category_id = $url_id;
        }
        $category = new Category($category_id, rex_clang::getCurrentId());
    }
}

$hide_application_hint = 'REX_VALUE[2]' === 'true' ? true : false; /** @phpstan-ignore-line */
$show_json_ld = 'REX_VALUE[3]' === 'true' ? true : false; /** @phpstan-ignore-line */
$show_application_form = 'REX_VALUE[4]' === 'true' ? true : false; /** @phpstan-ignore-line */

if (rex::isBackend()) {
    // Ausgabe im BACKEND
?>
	<h1 style="font-size: 1.5em;">Stellenmarkt Ausgabe</h1>
<?php
    if ($category instanceof Category) {
        echo '<p>Anzuzeigende Kategorie: '. rex_escape($category->name) .'</p>';
    } else {
        echo '<p>Anzuzeigende Kategorien: Alle</p>';
    }
    if ($show_json_ld) { /** @phpstan-ignore-line */
        echo '<p>Die Anzeigen werden im JSON-LD Format für z.B. Google Jobs veröffentlicht.</p>';
    } else {
        echo '<p>Die Anzeigen werden NICHT im JSON-LD Format für z.B. Google Jobs veröffentlicht.</p>';
    }
} else {
    // FRONTEND Output

    // Output job details
    if (filter_input(INPUT_GET, 'job_id', FILTER_VALIDATE_INT, ['options' => ['default' => 0]]) > 0 || 'job_id' === $url_namespace) {
        $job_id = (int) filter_input(INPUT_GET, 'job_id', FILTER_VALIDATE_INT);
        if (\rex_addon::get('url')->isAvailable() && $url_id > 0) {
            $job_id = $url_id;
        }

        $job = new Job($job_id, rex_clang::getCurrentId());
        // Redirect if object is not online
        if ('online' !== $job->online_status) {
            rex_redirect(rex_article::getNotfoundArticleId(), rex_clang::getCurrentId());
        }
        echo '<div class="col-12 col-lg-8">';
        echo '<article class="job-box">';
        echo '<img src="'. rex_escape('' !== $job->picture ? rex_media_manager::getUrl('jobs_jobheader', $job->picture) : \rex_url::addonAssets('jobs', 'noavatar.jpg'))  .'" alt="'. rex_escape(strip_tags($job->name)) .'">';
        if ('' !== $job->prolog) { /** @phpstan-ignore-line */
            echo '<div class="prolog">'. $job->prolog .'</div>';
        }
        echo '<div class="heading">';
        echo '<h2>'. rex_escape($job->name) .'</h2>';
        if ('' !== $job->city || '' !== $job->reference_number) {
            echo '<p><b>';
            if ('' !== $job->city) {
                echo \Sprog\Wildcard::get('jobs_region', $job->clang_id) .': '. rex_escape($job->city) . ('' !== $job->reference_number ? ' / ' : '');
            }
            if ('' !== $job->reference_number) {
                echo \Sprog\Wildcard::get('jobs_reference_number', $job->clang_id) .': '. rex_escape($job->reference_number);
            }
            echo '</b></p>';
        }
        if ($job->salary_min > 0 || $job->salary_max > 0 || '' !== $job->salary_currency || '' !== $job->salary_unit_text) {
            $clang_code = rex_clang::get($job->clang_id)?->getCode() ?? '';
            $number_decimal = str_starts_with($clang_code, 'en') ? '.' : ',';
            $number_thousands = str_starts_with($clang_code, 'en') ? ',' : '.';

            $salary_range = '';
            if ($job->salary_min > 0 && $job->salary_max > 0) {
                $salary_range = number_format($job->salary_min, 0, $number_decimal, $number_thousands)
                    .' - '. number_format($job->salary_max, 0, $number_decimal, $number_thousands);
            } elseif ($job->salary_min > 0) {
                $salary_range = number_format($job->salary_min, 0, $number_decimal, $number_thousands);
            } elseif ($job->salary_max > 0) {
                $salary_range = number_format($job->salary_max, 0, $number_decimal, $number_thousands);
            }

            $currency_label = $job->salary_currency;
            if ('EUR' === strtoupper($currency_label)) {
                $currency_label = 'Euro';
            }

            $salary_value = trim($salary_range . ('' !== $currency_label ? ' '. $currency_label : ''));

            $unit_label = '';
            if ('' !== $job->salary_unit_text) {
                $unit_key = 'jobs_salary_unit_'. strtoupper($job->salary_unit_text);
                $unit_label = \Sprog\Wildcard::get($unit_key, $job->clang_id);
                if ($unit_label === $unit_key) {
                    $unit_label = $job->salary_unit_text;
                }
                $unit_label = trim($unit_label);
            }

            if ('' !== $salary_value) {
                $salary_label = \Sprog\Wildcard::get('jobs_salary', $job->clang_id);
                if ('' !== $unit_label) {
                    $salary_label .= ' ('. $unit_label .')';
                }
                echo '<p><b>'. $salary_label .': '. $salary_value .'</b></p>';
            }
        }
        if ($job->work_hours > 0) {
            echo '<p><b>'. \Sprog\Wildcard::get('jobs_work_hours', $job->clang_id) .': '. $job->work_hours .' h</b></p>';
        }
        echo '</div>';

        $application_form = rex_request('apply', 'int', 0) > 0 ? true : false;
        $job_application_link = $job->clang_id === rex_clang::getCurrentId() ? $job->getUrl() . (false !== strstr($job->getUrl(), '?') ? '&' : '?') .'apply=1' : rex_getUrl('', '', ['job_id' => $job->job_id, 'target_clang' => $job->clang_id, 'apply' => 1]);
        if ($application_form) {
            echo '<a name="application-form" class="anchor"></a>';
            echo '<h3>'. \Sprog\Wildcard::get('jobs_application_link', $job->clang_id) .'</h3>';
            $yform = new rex_yform();
            $form_data = 'hidden|job_name|'. $job->name . ('' !== $job->reference_number ? ' (Referenznummer: '. $job->reference_number .')' : '') .'|REQUEST
					hidden|job_clang_id|'. $job->clang_id .'|REQUEST
					text|name|'. \Sprog\Wildcard::get('d2u_helper_module_form_name', $job->clang_id) .' *|||{"required":"required"}
					text|address|'. \Sprog\Wildcard::get('d2u_helper_module_form_street', $job->clang_id) .'|||
					text|zip|'. \Sprog\Wildcard::get('d2u_helper_module_form_zip', $job->clang_id) .'|||
					text|city|'. \Sprog\Wildcard::get('d2u_helper_module_form_city', $job->clang_id) .'|||
					text|phone|'. \Sprog\Wildcard::get('d2u_helper_module_form_phone', $job->clang_id) .' *|||{"required":"required"}
					text|email|'. \Sprog\Wildcard::get('d2u_helper_module_form_email', $job->clang_id) .' *|||{"required":"required"}
					textarea|message|'. \Sprog\Wildcard::get('d2u_helper_module_form_message', $job->clang_id);
            if (rex_addon::get('yform_spam_protection')->isAvailable()) {
                $form_data .= '
					spam_protection|honeypot|Leave empty|'. \Sprog\Wildcard::get('d2u_helper_module_form_validate_spam_detected', $job->clang_id) .'|0';
            } else {
                $form_data .= '
					php|validate_timer|Spamprotection|<input name="validate_timer" type="hidden" value="'. microtime(true) .'" />|
					validate|customfunction|validate_timer|TobiasKrais\D2UHelper\FrontendHelper::yform_validate_timer|10|'. \Sprog\Wildcard::get('d2u_helper_module_form_validate_spambots', $job->clang_id) .'|

					html|honeypot||<div class="mail-validate hide">
					text|mailvalidate|'. \Sprog\Wildcard::get('d2u_helper_module_form_email', $job->clang_id) .'||no_db
					validate|compare_value|mailvalidate||!=|'. \Sprog\Wildcard::get('d2u_helper_module_form_validate_spam_detected', $job->clang_id) .'|
					html|honeypot||</div>';
            }
            $form_data .= '
					validate|empty|name|'. \Sprog\Wildcard::get('d2u_helper_module_form_validate_name', $job->clang_id) .'
					validate|empty|phone|'. \Sprog\Wildcard::get('d2u_helper_module_form_validate_phone', $job->clang_id) .'
					validate|empty|email|'. \Sprog\Wildcard::get('d2u_helper_module_form_validate_email', $job->clang_id) .'
					validate|type|email|email|'. \Sprog\Wildcard::get('d2u_helper_module_form_validate_email', $job->clang_id) .'
					validate|empty|privacy_policy_accepted|'. \Sprog\Wildcard::get('d2u_helper_module_form_validate_privacy_policy', $job->clang_id);

            $yform->setFormData(trim($form_data));
			if (rex_addon::get('uppy')->isAvailable()) {
				// Multi-file upload via the Uppy addon. Files are stored only
				// temporarily in redaxo/data (outside the media pool and not reachable
				// over the web), attached to the application mails and then deleted
				// again right after sending (callback below, post phase).
				echo \FriendsOfRedaxo\Uppy\Utils::init();
				$jobs_upload_dir = rex_path::data('jobs_applications_tmp');
				$jobs_upload_rel = ltrim(str_replace(rex_path::base(), '', $jobs_upload_dir), '/');
				$jobs_upload_locale = rex_clang::get($job->clang_id) instanceof rex_clang ? rex_clang::get($job->clang_id)->getCode() : '';
				$yform->setValueField('uppy_uploader', [
					'application_files',
					\Sprog\Wildcard::get('jobs_module_attachment', $job->clang_id),
					0, // category_id (unused, upload_folder disables the media pool)
					$jobs_upload_rel, // upload_folder relative to the REDAXO root
					10, // max_files
					30, // max_filesize in MB
					'.pdf,.odt,.doc,.docx,.zip',
					'', // enable_webcam
					'', // enable_image_editor
					'', // allow_mediapool
					'', // show_file_access
					'', // file_access_mode
					$jobs_upload_locale, // locale: use the job language (handles target_clang)
				]);
				$yform->setActionField('uppy2email', ['application_files', 'attachments']);
				$yform->setActionField('tpl2email', ['jobs_thanks_application', 'email']);
				$yform->setActionField('tpl2email', ['jobs_application', rex_config::get('jobs', 'email')]);
				$yform->setActionField('callback', [static function ($action) use ($jobs_upload_dir): void {
					$value = (string) ($action->params['value_pool']['email']['application_files'] ?? '');
					foreach (array_filter(array_map('trim', explode(',', $value))) as $filename) {
						$filename = basename(str_replace(["\0", '\\'], ['', '/'], $filename));
						if ('' === $filename || str_starts_with($filename, '.')) {
							continue;
						}
						$path = rtrim($jobs_upload_dir, '/') .'/'. $filename;
						if (is_file($path)) {
							@unlink($path);
						}
					}
				}, 'post']);
			} else {
				$upload_config = [
					'sizes' => ['min' => 100, 'max' => 100000],
					'allowed_extensions' => ['pdf', 'odt', 'doc', 'docx', 'zip'],
					'messages' => [
						'min_error' => \Sprog\Wildcard::get('jobs_module_attachment_min_error_msg', $job->clang_id),
						'max_error' => \Sprog\Wildcard::get('jobs_module_attachment_max_error_msg', $job->clang_id),
						'type_error' => \Sprog\Wildcard::get('jobs_module_attachment_type_error_msg', $job->clang_id),
						'empty_error' => \Sprog\Wildcard::get('jobs_module_attachment_empty_error_msg', $job->clang_id),
						'delete_file' => \Sprog\Wildcard::get('jobs_module_attachment_delete_file_msg', $job->clang_id),
						'system_error' => \Sprog\Wildcard::get('jobs_module_attachment_system_error_msg', $job->clang_id)
					]
				];
				$yform->setValueField('upload', ['upload', \Sprog\Wildcard::get('jobs_module_attachment', $job->clang_id), 'config' => json_encode($upload_config)]);
				$yform->setValueField('php', ['php_attach', \Sprog\Wildcard::get('jobs_module_attachment', $job->clang_id), '<?php if (isset($this->params["value_pool"]["files"])) { $this->params["value_pool"]["email_attachments"] = $this->params["value_pool"]["files"]; } ?>']);
				$yform->setActionField('tpl2email', ['jobs_thanks_application', 'email']);
				$yform->setActionField('tpl2email', ['jobs_application', rex_config::get('jobs', 'email')]);
			}

			$yform->setValueField('checkbox', ['privacy_policy_accepted', \Sprog\Wildcard::get('d2u_helper_module_form_privacy_policy', $job->clang_id), '0']);
			$yform->setValidateField('empty', ['privacy_policy_accepted', \Sprog\Wildcard::get('d2u_helper_module_form_validate_privacy_policy', $job->clang_id)]);

            $yform->setObjectparams('Error-occured', \Sprog\Wildcard::get('d2u_helper_module_form_validate_title', $job->clang_id));
            $yform->setObjectparams('form_action', $job_application_link);
            $yform->setObjectparams('form_anchor', 'application-form');
            $yform->setObjectparams('form_name', 'jobs_module_23_1_'. $this->getCurrentSlice()->getId()); /** @phpstan-ignore-line */
            $yform->setObjectparams('real_field_names', true);

            // action - showtext
            $yform->setActionField('showtext', [\Sprog\Wildcard::get('jobs_module_form_thanks', $job->clang_id),
                '<div class="rex-message"><div class="rex-info"><p>',
                '</p></div></div>',
                1]);

            echo $yform->getForm();
        } else {
            if ('' !== $job->summary) {
                echo '<br>';
                echo $job->summary;
            }
            if ('' !== $job->tasks_heading) {
                echo '<h3>'. rex_escape($job->tasks_heading) .'</h3>';
                echo prepareText($job->tasks_text);
            }
            if ('' !== $job->profile_heading) {
                echo '<h3>'. rex_escape($job->profile_heading) .'</h3>';
                echo prepareText($job->profile_text);
            }
            if ('' !== $job->offer_heading) {
                echo '<h3>'. rex_escape($job->offer_heading) .'</h3>';
                echo prepareText($job->offer_text);
            }
            if ('' !== $job->hr4you_url_application_form) {
                echo '<p><a target="_blank" rel="noopener noreferrer" href="'. rex_escape($job->hr4you_url_application_form) .'">'
                    .'<button class="d2u_application_form_button">'. \Sprog\Wildcard::get('jobs_application_link', $job->clang_id) .'<span class="jobs_arrow_right"></span></button></a></p>';
            } elseif ($show_application_form) { /** @phpstan-ignore-line */
                echo '<p><a href="'. rex_escape($job_application_link) .'" title="'. \Sprog\Wildcard::get('jobs_application_link', $job->clang_id) .'">'
                    .'<button class="d2u_application_form_button">'. \Sprog\Wildcard::get('jobs_application_link', $job->clang_id)
                    .'<span class="jobs_arrow_right"></span></button></a></p>';
            } elseif (false === $hide_application_hint) {
                echo '<p class="appendix">'. \Sprog\Wildcard::get('jobs_footer', $job->clang_id)
                    .'<br><br><a href="mailto:'. rex_escape((string) rex_config::get('jobs', 'email')) .'" title="'. rex_escape((string) rex_config::get('jobs', 'email')) .'">'. rex_escape((string) rex_config::get('jobs', 'email')) .'</a>'
                    .'</p>';
            }
        }
        echo '</article>';
        echo '</div>';
        echo '<div class="sp sections-less hide-for-medium-up"></div>';

        echo '<div class="col-12 col-lg-4">';
        if ($job->contact instanceof Contact) {
            echo '<div class="job-box contact">';
            echo '<div class="row">';
            echo '<div class="col-12">'. \Sprog\Wildcard::get('jobs_questions') .'</div>';

            echo '<div class="col-12 col-sm-4">';
            echo '<img src="'. rex_escape('' !== $job->contact->picture ? rex_media_manager::getUrl('jobs_contact', $job->contact->picture) : \rex_url::addonAssets('jobs', 'noavatar.jpg'))  .'" alt="'. rex_escape($job->contact->name) .'">';
            echo '</div>';

            echo '<div class="col-12 col-sm-8">';
            echo '<h3 class="contact-heading">'. rex_escape($job->contact->name) .'</h3>';
            if ('' !== $job->contact->phone) {
                echo \Sprog\Wildcard::get('jobs_phone', $job->clang_id) .': '. rex_escape($job->contact->phone) .'<br>';
            }
            if ('' !== $job->contact->email) {
                echo '<a href="mailto:'. rex_escape($job->contact->email) .'" title="'. rex_escape((string) rex_config::get('jobs', 'email')) .'">'.rex_escape($job->contact->email) .'</a>';
            }
            echo '</div>';

            if ('' !== $job->contact->phone_video) {
                echo '<div class="col-12">';
                echo '<a target="_blank" rel="noopener noreferrer" href="https://api.whatsapp.com/send?phone='. preg_replace('/[^0-9]/', '', $job->contact->phone_video) .'">'
                    .'<button class="d2u_application_form_button"><span class="jobs_video"></span>'. \Sprog\Wildcard::get('jobs_video_application', $job->clang_id) .'<span class="jobs_arrow_right"></span></button></a>';
                echo '</div>';
            }
            if ('' !== $job->hr4you_url_application_form) {
                echo '<div class="col-12">';
                echo '<a target="_blank" rel="noopener noreferrer" href="'. rex_escape($job->hr4you_url_application_form) .'">'
                    .'<button class="d2u_application_form_button">'. \Sprog\Wildcard::get('jobs_application_link', $job->clang_id) .'<span class="jobs_arrow_right"></span></button></a>';
                echo '</div>';
            } elseif ($show_application_form) { /** @phpstan-ignore-line */
                echo '<div class="col-12">';
                echo '<a href="'. rex_escape($job_application_link) .'" title="'. \Sprog\Wildcard::get('jobs_application_link', $job->clang_id) .'">'
                    .'<button class="d2u_application_form_button">'. \Sprog\Wildcard::get('jobs_application_link', $job->clang_id)
                    .'<span class="jobs_arrow_right"></span></button></a>';
                echo '</div>';
            }
            echo '</div>';
            echo '</div>';
        }
        $faq_article = rex_article::get((int) rex_config::get('jobs', 'faq_article_id'));
        if ($faq_article instanceof rex_article) {
            echo '<div class="job-box faq">';
            echo '<div class="row">';

            echo '<div class="col-4 jobs_questionmark_center"><span class="jobs_big_questionmark">?</span></div>';

            echo '<div class="col-8">';
            echo '<h3 class="contact-heading">'. \Sprog\Wildcard::get('jobs_faq', $job->clang_id) .'</h3>';
            echo '<p>'. \Sprog\Wildcard::get('jobs_faq_text', $job->clang_id) .'</p>';
            echo '<a href="'. rex_escape($faq_article->getUrl()) .'" title="'. rex_escape($faq_article->getName()) .'">'
            .'<button class="d2u_application_form_button">'. \Sprog\Wildcard::get('jobs_faq_link', $job->clang_id)
            .'<span class="jobs_arrow_right"></span></button></a>';
            echo '</div>';

            echo '</div>';
            echo '</div>';
        }
        echo '</div>';

        echo '</div>';

        // Show job as JSON-LD
        if ($show_json_ld) { /** @phpstan-ignore-line */
            echo $job->getJsonLdCode();
        }
    } else {
        // Output Job list
        $jobs = Job::getAll(rex_clang::getCurrentId(), $category_id, true);
        echo '<div class="col-12">';
        echo '<div class="row" data-match-height>';
        $filter_categories = [];
        $filter_cities = [];
        echo '<div class="col-12">';
        echo '<h1>'. \Sprog\Wildcard::get('jobs_vacancies', rex_clang::getCurrentId()) .' ';
        if (false !== $category) {
            echo rex_escape($category->name);
        }
        echo '</h1>';
        echo '</div>';
        if (count($jobs) > 0) {

            // Job filter
            $filter_categories = Category::getAll(rex_clang::getCurrentId(), true);
            $filter_cities = Job::getAllCities(rex_clang::getCurrentId(), true);
            if (0 === $category_id && count($jobs) > 1 && (count($filter_categories) > 1 || count($filter_cities) > 1)) { /** @phpstan-ignore-line */
                echo '<div class="col-12 jobs_filters">';
                if (count($filter_categories) > 1) {
                    echo '<label for="filter">'. \Sprog\Wildcard::get('jobs_catgories') .':</label>';
                    echo '<select id="filter_categories">';
                    echo '<option value="all">'. \Sprog\Wildcard::get('jobs_all') .'</option>';
                    foreach ($filter_categories as $filter_category) {
                        echo '<option value="'. rex_escape(rex_string::normalize($filter_category->name)) .'">'. rex_escape($filter_category->name) .'</option>';
                    }
                    echo '</select>';
                } else {
                    echo '<input id="filter_categories" type="hidden" value="all">';
                }
                if (count($filter_cities) > 1) {
                    echo '<label for="filter">'. \Sprog\Wildcard::get('jobs_cities') .':</label>';
                    echo '<select id="filter_cities">';
                    echo '<option value="all">'. \Sprog\Wildcard::get('jobs_all') .'</option>';
                    foreach ($filter_cities as $filter_city) {
                        echo '<option value="'. rex_escape(rex_string::normalize($filter_city)) .'">'. rex_escape($filter_city) .'</option>';
                    }
                    echo '</select>';
                } else {
                    echo '<input id="filter_cities" type="hidden" value="all">';
                }
                echo '</div>';
                // Job filter JS follows below
            }

            foreach ($jobs as $job) {
                $category_classes = [];
                foreach ($job->categories as $job_category) {
                    $category_classes[] = rex_string::normalize($job_category->name);
                }
                echo '<div class="col-12 col-md-6 col-lg-4 d2u_job'. (count($category_classes) > 0 ? ' '. rex_escape(implode(' ', $category_classes)) : '')  . ('' !== $job->city ? ' '. rex_escape(rex_string::normalize($job->city)) : '') .'">';
                echo '<a href="'. rex_escape($job->getUrl()) .'" class="job-box-list-link" title="'. rex_escape(strip_tags($job->name)).'">';
                echo '<div class="job-box job-box-list" data-height-watch>';
                echo '<img src="'. rex_escape('' !== $job->picture ? rex_media_manager::getUrl('jobs_joblist', $job->picture) : \rex_url::addonAssets('jobs', 'noavatar.jpg'))  .'" alt="'. rex_escape(strip_tags($job->name)) .'">';
                echo '<h2>'. rex_escape($job->name) .'</h2>';
                if ('' !== $job->city || '' !== $job->reference_number) {
                    echo '<p>';
                    if ('' !== $job->city) {
                        echo \Sprog\Wildcard::get('jobs_region', rex_clang::getCurrentId()) .': '. rex_escape($job->city) . ('' !== $job->reference_number ? ' / ' : '');
                    }
                    if ('' !== $job->reference_number) {
                        echo \Sprog\Wildcard::get('jobs_reference_number', rex_clang::getCurrentId()) .': '. rex_escape($job->reference_number);
                    }
                    echo '</p>';
                }
                echo '</div>';
                echo '</a>';
                echo '</div>';
            }
        }
        echo '<div id="jobs_no_vacancies" class="col-12"'. (0 === count($jobs) ? ' style="display: block;"' : '') .'>';
        echo '<p>'. \Sprog\Wildcard::get('jobs_no_jobs_found', rex_clang::getCurrentId()) .'</p>';
        echo '</div>';

        echo '</div>';
        echo '</div>';

        // Job filter JS
        if (0 === $category_id && count($jobs) > 1 && (count($filter_categories) > 1 || count($filter_cities) > 1)) { /** @phpstan-ignore-line */
    ?>
        <script>
            const jobs_filter_categories = document.getElementById('filter_categories');
            const jobs_filter_cities = document.getElementById('filter_cities');
            const jobs_elementsToShow = [];

            /** Make jobs visible or hide them according to filter selection */
            function jobs_toggleElements() {
                const jobs_filter_categories_all = jobs_filter_categories.value === 'all';
                const jobs_filter_cities_all = jobs_filter_cities.value === 'all';
                let jobs_one_element_visible = false;

                jobs_elementsToShow.forEach(el => {
                    let style = '';
                    if ((jobs_filter_categories_all && jobs_filter_cities_all)
                        || (jobs_filter_categories_all && el.classList.contains(jobs_filter_cities.value))
                        || (el.classList.contains(jobs_filter_categories.value) && jobs_filter_cities_all)
                        || (el.classList.contains(jobs_filter_categories.value) && el.classList.contains(jobs_filter_cities.value))
                            ) {
                        style = 'block';
                        jobs_one_element_visible = true;
                    }
                    else {
                        style = 'none';
                    }
                    el.style.display = style;
                });

                if(jobs_one_element_visible) {
                    document.getElementById('jobs_no_vacancies').style.display = 'none';
                }
                else {
                    document.getElementById('jobs_no_vacancies').style.display = 'block';
                }

                // Change style for non-default values
                if(jobs_filter_categories.value === 'all') {
                    jobs_filter_categories.classList.remove('jobs_filter_select_not_all');
                }
                else {
                    jobs_filter_categories.classList.add('jobs_filter_select_not_all');
                }
                if(jobs_filter_cities.value === 'all') {
                    jobs_filter_cities.classList.remove('jobs_filter_select_not_all');
                }
                else {
                    jobs_filter_cities.classList.add('jobs_filter_select_not_all');
                }
            }

            // find jobs and put them in an array
            document.querySelectorAll('.d2u_job').forEach(el => {
                if (el.classList.length > 0) {
                    jobs_elementsToShow.push(el);
                }
            });

            jobs_toggleElements();

            jobs_filter_categories.addEventListener('change', jobs_toggleElements);
            jobs_filter_cities.addEventListener('change', jobs_toggleElements);
        </script>
    <?php
        }
    }
}
