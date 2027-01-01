<?php
/**
 * Checkbox Field
 *
 * @package SimpleCalendar/Admin
 */
namespace SimpleCalendar\Admin\Fields;

use SimpleCalendar\Abstracts\Field;

if (!defined('ABSPATH')) {
	exit(); // Exit if accessed directly.
}

/**
 * Checkbox input field.
 *
 * Outputs one single checkbox or a fieldset of checkboxes for multiple choices.
 *
 * @since 3.0.0
 */
class Checkbox extends Field
{
	/**
	 * Construct.
	 *
	 * @since 3.0.0
	 *
	 * @param array $field
	 */
	public function __construct($field)
	{
		$this->type_class = 'simcal-field-checkboxes';
		parent::__construct($field);
	}

	/**
	 * Outputs the field markup.
	 *
	 * @since 3.0.0
	 */
	public function html()
	{
		if (!empty($this->options) && count((array) $this->options) > 1) {
			if (!empty($this->description)) {
				$allowed_tooltip = ['i' => ['class' => [], 'data-tip' => []]];
				echo '<p class="description">' .
					wp_kses_post($this->description) .
					' ' .
					wp_kses($this->tooltip, $allowed_tooltip) .
					'</p>';
			} ?>
			<fieldset class="<?php echo esc_attr($this->class); ?>" <?php echo !empty($this->style)
	? 'style="' . esc_attr($this->style) . '"'
	: ''; ?>>
				<?php if (!empty($this->title)) {
    	echo '<legend class="screen-reader-text"><span>' . esc_html($this->title) . '</span></legend>';
    } ?>
				<ul>
					<?php foreach ($this->options as $option => $name): ?>
						<li>
							<label for="<?php echo esc_attr($this->id . '-' . trim(strval($option))); ?>">
								<input name="<?php echo esc_attr($this->name); ?>"
								       id="<?php echo esc_attr($this->id . '-' . trim(strval($option))); ?>"
								       class="simcal-field simcal-field-checkbox"
								       type="checkbox"
								       value="<?php echo esc_attr(trim(strval($option))); ?>"
										<?php checked($this->value, 'yes', true); ?>
									<?php echo wp_kses_post($this->attributes); ?>
									/><?php echo esc_attr($name); ?>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
			</fieldset>
			<?php
		} else {
			 ?>
			<span class="simcal-field-bool" <?php echo $this->style ? 'style="' . esc_attr($this->style) . '"' : ''; ?>>
				<?php if (!empty($this->title)): ?>
					<span class="screen-reader-text"><?php echo esc_html($this->title); ?></span>
				<?php endif; ?>
				<input name="<?php echo esc_attr($this->name); ?>"
				       type="checkbox"
				       id="<?php echo esc_attr($this->id); ?>"
				       class="simcal-field simcal-field-checkbox sc-chk-box <?php echo esc_attr($this->class); ?>"
				       value="yes"
					<?php checked($this->value, 'yes', true); ?>
					<?php echo wp_kses_post($this->attributes); ?>/><?php echo !empty($this->text)
	? wp_kses($this->text, ['label' => ['for' => [], 'class' => []]])
	: esc_html__('Yes', 'google-calendar-events'); ?>
			</span>
			<?php
   $allowed_tooltip = ['i' => ['class' => [], 'data-tip' => []]];
   echo wp_kses($this->tooltip, $allowed_tooltip);
   if (!empty($this->description)) {
   	echo '<p class="description">' . wp_kses_post($this->description) . '</p>';
   }

		}
	}
}
