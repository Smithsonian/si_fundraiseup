<?php

namespace Drupal\si_fundraiseup\Form;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure EDAN API settings for this site.
 */
class siFundraiseUpAdminForm extends ConfigFormBase {

  /**
   * The module handler.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected ModuleHandlerInterface $moduleHandler;

  /**
   * {@inheritdoc}
   *
   * The module handler is set on the instance rather than passed to the
   * constructor so that this form is not tied to a particular ConfigFormBase
   * constructor signature.
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->moduleHandler = $container->get('module_handler');

    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'si_fundraiseup_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['si_fundraiseup.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('si_fundraiseup.settings');

    $form['code'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Unit Code'),
	    '#description' => $this->t("Enter the id provided by FundraiseUp.  In the javascript snippet provided, the code is usually at the end of the snippet, in the following format: (window,document,'script','FundraiseUp','ExampleID');</script>"),
      '#default_value' => $config->get('code') ?? '',
      '#maxlength' => 255,
      '#size' => 60,
      '#required' => TRUE,
    ];

    $form['csp'] = [
      '#type' => 'details',
      '#title' => $this->t('Content Security Policy'),
      '#open' => TRUE,
      '#tree' => TRUE,
      '#description' => $this->t('The hosts every Fundraise Up account needs are always added to the policy. The payment methods below load additional third party code, so their hosts are only added when they are in use. Enable the ones that are turned on in your Fundraise Up dashboard.'),
      '#access' => $this->moduleHandler->moduleExists('csp'),
    ];

    $form['csp']['paypal'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('PayPal'),
      '#description' => $this->t('Allows @hosts.', ['@hosts' => '*.paypal.com, *.paypalobjects.com']),
      '#default_value' => $config->get('csp.paypal') ?? TRUE,
    ];

    $form['csp']['google_pay'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Google Pay'),
      '#description' => $this->t('Allows @hosts.', ['@hosts' => 'pay.google.com, google.com/pay']),
      '#default_value' => $config->get('csp.google_pay') ?? TRUE,
    ];

    $form['csp']['address_lookup'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Address autocomplete'),
      '#description' => $this->t('Allows @hosts. Only used by UK based Fundraise Up accounts.', ['@hosts' => 'api.addressy.com']),
      '#default_value' => $config->get('csp.address_lookup') ?? FALSE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    // The code is placed inside a JavaScript string literal in the snippet, so
    // restrict it to the characters Fundraise Up actually issues rather than
    // relying on filtering after the fact.
    $code = trim($form_state->getValue('code'));
    if ($code !== '' && !preg_match('/^[A-Za-z0-9_-]+$/', $code)) {
      $form_state->setErrorByName('code', $this->t('The unit code may only contain letters, numbers, hyphens and underscores.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('si_fundraiseup.settings');

    $config->set('code', trim($form_state->getValue('code')));

    // The Content Security Policy options are hidden when the CSP module is not
    // installed, in which case the stored values are left untouched.
    if ($form['csp']['#access']) {
      foreach (['paypal', 'google_pay', 'address_lookup'] as $option) {
        $config->set('csp.' . $option, (bool) $form_state->getValue(['csp', $option]));
      }
    }
		else {
			$config->set('csp', []);
		}

    $config->save();

    parent::submitForm($form, $form_state);
  }
}

