<?php
// don't load directly
if (! defined('ABSPATH') ) {
  die();
}

/**
 * Plugin Name: Lead Source Tracker for Gravity Forms [EDITED]
 *
 * @package   gravity-forms-lead-source-tracker
 * @author  DraftPress <support@draftpress.com>
 * @copyright 2023 DraftPress
 * @license   GPLv2
 *
 * @wordpress-plugin
 * Plugin URI: https://draftpress.com/products
 * Description: Add tracking fields inside of Gravity Forms
 * Version: 2.0.0
 * Requires at least: 4.9
 * Requires PHP Version: 5.6.20
 * Author: DraftPress
 * Author URI: https://draftpress.com/
 * Disclaimer: Use at your own risk. No warranty expressed or implied is provided.
 */

if ( ! class_exists( 'GFForms' ) ) {
  die();
}

define( 'GF_LEAD_TRACKER_VERSION', '2.0.0');
define( 'GF_CAMPAIGN_FIELD_SLUG', 'gfcampaign' );

require_once "classes/class-gf-field-hiddengroup.php";
require_once "classes/class-gf-field-googleanalytics.php";
require_once "classes/class-gf-field-deviceinfo.php";
require_once "classes/class-gf-field-sem.php";
require_once "classes/class-gf-field-marin.php";
require_once "classes/class-gf-field-analyticsuserid.php";

GFForms::include_feed_addon_framework();
GFForms::include_addon_framework();

class Gravity_Forms_Lead_Source_Tracker extends GFAddOn {

  protected $_min_gravityforms_version = '2.4';
  protected $_slug = 'gravity-forms-lead-source-tracker';
  protected $_path = 'gravity-forms-lead-source-tracker/gravity-forms-lead-source-tracker.php';
  protected $_full_path = __FILE__;
  protected $_title = 'Lead Source Tracker for Gravity Forms';
  protected $_short_title = 'Lead Source Tracker';

  protected static $instance;
  
  public $file = __FILE__;
  
  var $settings;

  // /**
  //  * Get an instance of this class.
  //  *
  //  * @return Gravity_Forms_Lead_Source_Tracker
  //  */
  // public static function get_instance()
  // {
  //   if (self::$_instance == null ) {
  //     self::$_instance = new Gravity_Forms_Lead_Source_Tracker();
  //   }

  //   return self::$_instance;
  // }
  
  public static function get_instance() {
    if ( empty( self::$instance ) && ! ( self::$instance instanceof Gravity_Forms_Lead_Source_Tracker ) ) {
    self::$instance = new Gravity_Forms_Lead_Source_Tracker();
    }

    return self::$instance;
  }
  
  function __construct() {
    $this->settings = [
      'version' => GF_LEAD_TRACKER_VERSION,
      'url' => plugin_dir_url( __FILE__ ),
      'path' => plugin_dir_path( __FILE__ )
    ];
  }

  /**
   * Handles hooks and loading of language files.
   */
  public function init()
  {
    add_action('wp_head', array( $this, 'whichbrowser' ));
    // add_action('wp_head', array( $this, 'set_tracker_parms' ), 100);
    add_action('wp_footer', array( $this, 'gf_lead_tracker_scripts' ), 5);
    // add_action('wp_footer', array( $this, 'loadCampaignData' ), 100);

    parent::init();
  }

  /**
   * Configures the settings which should be rendered on the add-on settings tab.
   *
   * @return array
   */
  public function plugin_settings_fields()
  {
    return array(
      array(
        'title'  => esc_html__(
          'Lead Source Tracker Add-On Settings',
          GF_CAMPAIGN_FIELD_SLUG
        ),
        'fields' => array(
          array(
            'name'      => 'gf_tracker_attribution',
            'label'     => esc_html__(
              'Attribution Model',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'required'    => true,
            'type'      => 'select',
            'class'     => 'small',
            'default_value' => 'last',
            'choices'     => array(
              array(
                'label' => esc_html__(
                  'Last Touch',
                  GF_CAMPAIGN_FIELD_SLUG
                ),
                'value' => 'last',
              ),
              array(
                'label' => esc_html__(
                  'First Touch',
                  GF_CAMPAIGN_FIELD_SLUG
                ),
                'value' => 'first',
              ),
            ),
            'tooltip'     => esc_html__(
              'Campaign attribuition model determines if the campaign information is updated on return visits or if the original campaign is maintained',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'tooltip_class' => 'tooltipclass',
          ),
          array(
            'type'        => 'text',
            'id'        => 'gf_tracker_cookie_lifetime',
            'name'        => 'gf_tracker_cookie_lifetime',
            'label'       => esc_html__(
              'Cookie Lifetime (days)',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'required'      => true,
            'default_value'   => '30',
            'class'       => 'medium',
            'tooltip'       => esc_html__(
              'The lifetime of the first touch campaign data.  This value is extended each time a visitor returns to the site.',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'tooltip_class'   => 'tooltipclass',
            'feedback_callback' => array( $this, 'validate_int' ),
          ),
          array(
            'type'        => 'text',
            'id'        => 'gf_tracker_name',
            'name'        => 'gf_tracker_name',
            'label'       => esc_html__(
              'Campaign Name',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'required'      => true,
            'default_value'   => 'utm_campaign',
            'class'       => 'medium',
            'tooltip'       => esc_html__(
              'Query String Variable that is used to set campaign name',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'tooltip_class'   => 'tooltipclass',
            'feedback_callback' => array( $this, 'no_whitespace' ),
          ),
          array(
            'type'        => 'text',
            'id'        => 'gf_tracker_source',
            'name'        => 'gf_tracker_source',
            'label'       => esc_html__(
              'Campaign Source',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'required'      => true,
            'default_value'   => 'utm_source',
            'class'       => 'medium',
            'tooltip'       => esc_html__(
              'Query String Variable that is used to set campaign source',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'tooltip_class'   => 'tooltipclass',
            'feedback_callback' => array( $this, 'no_whitespace' ),
          ),
          array(
            'type'        => 'text',
            'id'        => 'gf_tracker_medium',
            'name'        => 'gf_tracker_medium',
            'label'       => esc_html__(
              'Campaign Medium',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'required'      => true,
            'default_value'   => 'utm_medium',
            'class'       => 'medium',
            'tooltip'       => esc_html__(
              'Query String Variable that is used to set campaign medium',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'tooltip_class'   => 'tooltipclass',
            'feedback_callback' => array( $this, 'no_whitespace' ),
          ),
          array(
            'type'        => 'text',
            'id'        => 'gf_tracker_term',
            'name'        => 'gf_tracker_term',
            'label'       => esc_html__(
              'Campaign Term',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'required'      => true,
            'default_value'   => 'utm_term',
            'class'       => 'medium',
            'tooltip'       => esc_html__(
              'Query String Variable that is used to set campaign term',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'tooltip_class'   => 'tooltipclass',
            'feedback_callback' => array( $this, 'no_whitespace' ),
          ),
          array(
            'type'        => 'text',
            'id'        => 'gf_tracker_content',
            'name'        => 'gf_tracker_content',
            'label'       => esc_html__(
              'Campaign Content',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'required'      => true,
            'default_value'   => 'utm_content',
            'class'       => 'medium',
            'tooltip'       => esc_html__(
              'Query String Variable that is used to set campaign content',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'tooltip_class'   => 'tooltipclass',
            'feedback_callback' => array( $this, 'no_whitespace' ),
          ),
          array(
            'type'        => 'text',
            'id'        => 'aq_matchtype',
            'name'        => 'aq_matchtype',
            'label'       => esc_html__(
              'Match Type',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'required'      => true,
            'default_value'   => 'utm_matchtype',
            'class'       => 'medium',
            'tooltip'       => esc_html__(
              'Query String Variable that is used to set campaign match type',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'tooltip_class'   => 'tooltipclass',
            'feedback_callback' => array( $this, 'no_whitespace' ),
          ),
          array(
            'type'        => 'text',
            'id'        => 'aq_marin_kwid',
            'name'        => 'aq_marin_kwid',
            'label'       => esc_html__(
              'Marin KW ID',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'required'      => true,
            'default_value'   => 'mkwid',
            'class'       => 'medium',
            'tooltip'       => esc_html__(
              'Query String Variable that is used to set the Marin KW ID',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'tooltip_class'   => 'tooltipclass',
            'feedback_callback' => array( $this, 'no_whitespace' ),
          ),
          array(
            'type'        => 'text',
            'id'        => 'aq_marin_pcrid',
            'name'        => 'aq_marin_pcrid',
            'label'       => esc_html__(
              'Marin Creative ID',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'required'      => true,
            'default_value'   => 'pcrid',
            'class'       => 'medium',
            'tooltip'       => esc_html__(
              'Query String Variable that is used to set the Marin Content ID',
              GF_CAMPAIGN_FIELD_SLUG
            ),
            'tooltip_class'   => 'tooltipclass',
            'feedback_callback' => array( $this, 'no_whitespace' ),
          ),
        ),
      ),
    );
  }

  public function whichbrowser()
  {
    /*
    $mypath = plugins_url('lib/whichbrowser/server/detect.php', __FILE__);
    ?>
    <script>
      (function () {
        var p = [], w = window, d = document, e = f = 0;
        p.push('ua=' + encodeURIComponent(navigator.userAgent));
        e |= w.ActiveXObject ? 1 : 0;
        e |= w.opera ? 2 : 0;
        e |= w.chrome ? 4 : 0;
        e |= 'getBoxObjectFor' in d || 'mozInnerScreenX' in w ? 8 : 0;
        e |= ('WebKitCSSMatrix' in w || 'WebKitPoint' in w || 'webkitStorageInfo' in w || 'webkitURL' in w) ? 16 : 0;
        e |= (e & 16 && ({}.toString).toString().indexOf("\\n") === -1) ? 32 : 0;
        p.push('e=' + e);
        f |= 'sandbox' in d.createElement('iframe') ? 1 : 0;
        f |= 'WebSocket' in w ? 2 : 0;
        f |= w.Worker ? 4 : 0;
        f |= w.applicationCache ? 8 : 0;
        f |= w.history && history.pushState ? 16 : 0;
        f |= d.documentElement.webkitRequestFullScreen ? 32 : 0;
        f |= 'FileReader' in w ? 64 : 0;
        p.push('f=' + f);
        p.push('r=' + Math.random().toString(36).substring(7));
        p.push('w=' + screen.width);
        p.push('h=' + screen.height);
        var s = d.createElement('script');
        s.src = '<?php echo $mypath; ?>?' + p.join('&');
        d.getElementsByTagName('head')[0].appendChild(s);
      })();
    </script>
    <?php
    */

    wp_enqueue_script(
      'gf_tracker_js_browser_detect',
      plugins_url('js/browser-detect.js', __FILE__),
      null,
      GF_LEAD_TRACKER_VERSION,
      false
    );

    $this->set_tracker_parms();
  }

  public function set_tracker_parms()
  {
    $attribution = $this->get_plugin_setting('gf_tracker_attribution') ?: 'last';
    $nameqs    = $this->get_plugin_setting('gf_tracker_name') ?: 'utm_campaign';
    $sourceqs  = $this->get_plugin_setting('gf_tracker_source') ?: 'utm_source';
    $mediumqs  = $this->get_plugin_setting('gf_tracker_medium') ?: 'utm_medium';
    $termqs    = $this->get_plugin_setting('gf_tracker_term') ?: 'utm_term';
    $contentqs   = $this->get_plugin_setting('gf_tracker_content') ?: 'utm_content';
    $matchtypeqs = $this->get_plugin_setting('aq_matchtype') ?: 'utm_matchtype';
    $mkwidqs   = $this->get_plugin_setting('aq_marin_kwid') ?: 'mkwid';
    $pcridqs   = $this->get_plugin_setting('aq_marin_pcrid') ?: 'pcrid';

    // $script = '<script>' . PHP_EOL;
    // $script .= "var df_gf_tracker = { attribution: '{$attribution}',"
    //      . PHP_EOL;
    // $script .= "	QS: {" . PHP_EOL;
    // $script .= "		campaign: '{$nameqs}'," . PHP_EOL;
    // $script .= "		source:  '{$sourceqs}'," . PHP_EOL;
    // $script .= "		medium: '{$mediumqs}'," . PHP_EOL;
    // $script .= "		term: '{$termqs}'," . PHP_EOL;
    // $script .= "		content: '{$contentqs}'," . PHP_EOL;
    // $script .= "		matchtype: '{$matchtypeqs}'," . PHP_EOL;
    // $script .= "		marinkwid: '{$mkwidqs}'," . PHP_EOL;
    // $script .= "		marinpcrid: '{$pcridqs}'," . PHP_EOL;
    // $script .= "	}	};" . PHP_EOL;
    // /*
    // $script .= "var AqAttribution = '{$attribution}';" . PHP_EOL;
    // $script .= "var AqCampaignQS = '{$nameqs}';" . PHP_EOL;
    // $script .= "var AqSourceQS =  '{$sourceqs}';" . PHP_EOL;
    // $script .= "var AqMediumQS = '{$mediumqs}';" . PHP_EOL;
    // $script .= "var AqTermQS = '{$termqs}';" . PHP_EOL;
    // $script .= "var AqContentQS = '{$contentqs}';" . PHP_EOL;
    // $script .= "var AqMatchTypeQS = '{$matchtypeqs}';" . PHP_EOL;
    // $script .= "var AqMKWIDQS = '{$mkwidqs}';" . PHP_EOL;
    // $script .= "var AqPCRIDQS = '{$pcridqs}';" . PHP_EOL;
    // */
    //
    // $script .= '</script>' . PHP_EOL;
    // echo $script;

    wp_localize_script( 'gf_tracker_js_browser_detect', 'df_gf_tracker', [
      'detectPath' => plugins_url('lib/whichbrowser/server/detect.php', __FILE__),
      'cookieLife' => $this->get_plugin_setting('gf_tracker_cookie_lifetime') ?: 30,
      'attribution' => $attribution,
      'QS' => [
        'campaign' => $nameqs,
        'source' => $sourceqs,
        'medium' => $mediumqs,
        'term' => $termqs,
        'content' => $contentqs,
        'matchtype' => $matchtypeqs,
        'marinkwid' => $mkwidqs,
        'marinpcrid' => $pcridqs,
      ],
    ] );

  }

  public function loadCampaignData()
  {
    /*
    ob_start();

    $cookieLife
          = ( $this->get_plugin_setting('gf_tracker_cookie_lifetime') );
    $cookieLife = ( $cookieLife ) ? $cookieLife : 30;
    ?>
    <!-- <script> -->
      const DFGFTrackerJS = {
        getUrlParameter: function (name) {
          name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
          var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
          var results = regex.exec(location.search);
          return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
        }
      };

      df_gf_tracker.DFLastLeadTracker = Cookies.getJSON('df_last_lead_tracker');
      df_gf_tracker.DFLeadTracker = Cookies.getJSON('df_lead_tracker');

      if (DFGFTrackerJS.getUrlParameter(df_gf_tracker.QS.source) != '') {
        df_gf_tracker.DFLastLeadTracker = {
          "campaign": DFGFTrackerJS.getUrlParameter(df_gf_tracker.QS.campaign).toLowerCase(),
          "source": DFGFTrackerJS.getUrlParameter(df_gf_tracker.QS.source).toLowerCase(),
          "medium": DFGFTrackerJS.getUrlParameter(df_gf_tracker.QS.medium).toLowerCase(),
          "term": DFGFTrackerJS.getUrlParameter(df_gf_tracker.QS.term).toLowerCase(),
          "content": DFGFTrackerJS.getUrlParameter(df_gf_tracker.QS.content).toLowerCase()
        };
      } else if (DFGFTrackerJS.getUrlParameter('utm_source') != '') {
        df_gf_tracker.DFLastLeadTracker = {
          "campaign": DFGFTrackerJS.getUrlParameter('utm_campaign').toLowerCase(),
          "source": DFGFTrackerJS.getUrlParameter('utm_source').toLowerCase(),
          "medium": DFGFTrackerJS.getUrlParameter('utm_medium').toLowerCase(),
          "term": DFGFTrackerJS.getUrlParameter('utm_term').toLowerCase(),
          "content": DFGFTrackerJS.getUrlParameter('utm_content').toLowerCase()
        };
      } else if (typeof df_gf_tracker.DFLastLeadTracker == 'undefined') {
        var source = campaign = '';
        try {
          if (typeof document.referrer != 'undefined') {
            var a = document.createElement('a');
            a.href = document.referrer;
          }
          if (a.hostname != location.hostname) {
            source = a.hostname;
            campaign = 'seo';
          }

        } catch (e) {
          console.log(e.message);
        }

        df_gf_tracker.DFLastLeadTracker = {
          "campaign": campaign,
          "source": source.toLowerCase(),
          "medium": "",
          "term": "",
          "content": ""
        };
      }

      var mtype = DFGFTrackerJS.getUrlParameter(df_gf_tracker.QS.matchtype);
      if (mtype != '' || (typeof df_gf_tracker.DFLastLeadTracker.matchtype == 'undefined')) df_gf_tracker.DFLastLeadTracker.matchtype = mtype;

      var mkwid = DFGFTrackerJS.getUrlParameter(df_gf_tracker.QS.marinkwid);
      if (mkwid != '' || (typeof df_gf_tracker.DFLastLeadTracker.mkwid == 'undefined')) df_gf_tracker.DFLastLeadTracker.mkwid = mkwid;

      var pcrid = DFGFTrackerJS.getUrlParameter(df_gf_tracker.QS.marinpcrid);
      if (pcrid != '' || (typeof df_gf_tracker.DFLastLeadTracker.pcrid == 'undefined')) df_gf_tracker.DFLastLeadTracker.pcrid = pcrid;

      var gclid = DFGFTrackerJS.getUrlParameter('gclid');
      if (gclid != '' || (typeof df_gf_tracker.DFLastLeadTracker.gclid == 'undefined')) df_gf_tracker.DFLastLeadTracker.gclid = gclid;

      var fbclid = DFGFTrackerJS.getUrlParameter('fbclid');
      if (fbclid != '' || (typeof df_gf_tracker.DFLastLeadTracker.fbclid == 'undefined')) df_gf_tracker.DFLastLeadTracker.fbclid = fbclid;

      if (typeof df_gf_tracker.DFLeadTracker == 'undefined') {
        df_gf_tracker.DFLeadTracker = df_gf_tracker.DFLastLeadTracker;
      }

      Cookies.set('df_last_lead_tracker', df_gf_tracker.DFLastLeadTracker);
      Cookies.set('df_lead_tracker', df_gf_tracker.DFLeadTracker, {expires: <?php echo $cookieLife; ?> });

      df_gf_tracker.attribution = (typeof df_gf_tracker.attribution == 'undefined') ? 'last' : df_gf_tracker.attribution;

      if (df_gf_tracker.attribution == 'first') {
        df_gf_tracker.thisCampaign = df_gf_tracker.DFLeadTracker;
      } else {
        df_gf_tracker.thisCampaign = df_gf_tracker.DFLastLeadTracker;
      }
      if (typeof dataLayer != 'undefined') dataLayer.push(df_gf_tracker.thisCampaign);

      var whichURL = document.URL.substr(0, document.URL.lastIndexOf('/')) + '/lib/whichbrowser/server/detect.php';

      function waitForWhichBrowser(cb) {
        var callback = cb;

        function wait() {
          if (typeof WhichBrowser == 'undefined')
            window.setTimeout(wait, 100)
          else
            callback();
        }

        wait();
      }

      function updateCampaignFields() {
        waitForWhichBrowser(function () {
          try {
            deviceinfo = new WhichBrowser();

            var deviceFields = document.getElementsByClassName('gfield_aqDeviceInfo');
            for (var i = 0; i < deviceFields.length; i++) {
              var dfDeviceID = deviceFields[i].id;
              document.getElementById(dfDeviceID + "_1").value = deviceinfo.device.type;
              document.getElementById(dfDeviceID + "_2").value = deviceinfo.browser.name;
              document.getElementById(dfDeviceID + "_3").value = deviceinfo.os.name;
            }

            if (typeof dataLayer != 'undefined') dataLayer.push({
              "deviceType": deviceinfo.device.type,
              "deviceBrowser": deviceinfo.browser.name,
              "deviceOS": deviceinfo.os.name
            });
          } catch (e) {
            alert(e);
          }
        });

        var utmfields = document.getElementsByClassName('gfield_aqGoogleAnalytics');
        var dfGfTrackerCampaign = df_gf_tracker.thisCampaign;
        for (var i = 0; i < utmfields.length; i++) {
          var dfUTMID = utmfields[i].id;
          document.getElementById(dfUTMID + '_3').value = dfGfTrackerCampaign.campaign;
          document.getElementById(dfUTMID + '_1').value = dfGfTrackerCampaign.source;
          document.getElementById(dfUTMID + '_2').value = dfGfTrackerCampaign.medium;
          document.getElementById(dfUTMID + '_4').value = dfGfTrackerCampaign.term;
          document.getElementById(dfUTMID + '_5').value = dfGfTrackerCampaign.content;
        }

        var semfields = document.getElementsByClassName('gfield_aqSEM');
        for (i = 0; i < semfields.length; i++) {
          var dfFieldID = semfields[i].id;
          document.getElementById(dfFieldID + '_1').value = dfGfTrackerCampaign.matchtype;
          document.getElementById(dfFieldID + '_2').value = dfGfTrackerCampaign.gclid;
          document.getElementById(dfFieldID + '_3').value = dfGfTrackerCampaign.fbclid;
        }

        var marinfields = document.getElementsByClassName('gfield_aqMarin');
        for (i = 0; i < marinfields.length; i++) {
          var dfMarinID = marinfields[i].id;
          document.getElementById(dfMarinID + '_1').value = dfGfTrackerCampaign.mkwid;
          document.getElementById(dfMarinID + '_2').value = dfGfTrackerCampaign.pcrid;
        }
      }

      document.addEventListener("DOMContentLoaded", function (event) {
        updateCampaignFields();
      });
      var gforms = document.getElementsByClassName("gform_wrapper");
      for (var f = 0; f < gforms.length; f++) {
        gforms[f].addEventListener("DOMSubtreeModified", function (event) {
          updateCampaignFields();
        });
      }
    <!-- </script>
    <script> -->
      if (typeof ga != 'undefined') {
        ga(function (tracker) {
          var clientId = tracker.get('clientId');
          console.log('ClientID: ' + clientId);

          try {
            var aqGaUser = document.getElementsByClassName('ga_userid');
            for (i = 0; i < aqGaUser.length; i++) {
              document.getElementById(aqGaUser[i].id).value = clientId;
            }
          } catch (e) {
            console.log(e.message);
          }

        });
      }
    <!-- </script> -->
    <?php

    $content = ob_get_clean();

    wp_add_inline_script( 'gf_tracker_js_cookie', $content, 'after' );
    */
  }

  /**
   * Determine if value does NOT contain white space character(s)
   *
   * @param string $value
   *
   * @return boolean
   */
  public function no_whitespace( $value )
  {
    return ( ! preg_match('/\s+/', $value) && ( $value !== '' ) );
  }

  /**
   * Determine if value is number
   *
   * @param string $value
   *
   * @return boolean
   */
  public function validate_int( $value )
  {
    return ( preg_match('/^[1-9][0-9]*$/', $value) === 1 );
  }

  public function gf_lead_tracker_scripts()
  {
    wp_enqueue_script(
      'gf_tracker_js_cookie',
      plugins_url('js/js.cookie.min.js', __FILE__),
      null,
      GF_LEAD_TRACKER_VERSION,
      true
    );

    wp_enqueue_script(
      'gf_tracker_js_tracker',
      plugins_url('js/tracker.js', __FILE__),
      [ 'gf_tracker_js_cookie' ],
      GF_LEAD_TRACKER_VERSION,
      true
    );

    // $this->loadCampaignData();
  }
}

add_action(
  'gform_loaded',
  array( 'Lead_Source_Tracker_Gravity_Forms_AddOn_Bootstrap', 'load' ),
  5
);

if (! class_exists('Lead_Source_Tracker_Gravity_Forms_AddOn_Bootstrap') ) :
  class Lead_Source_Tracker_Gravity_Forms_AddOn_Bootstrap
  {
    public static function load()
    {
      if (! method_exists(
        'GFForms',
        'include_feed_addon_framework'
      )
      ) {
        return;
      }
      GFAddOn::register('Gravity_Forms_Lead_Source_Tracker');
    }
  }

endif;


include 'includes/updater.php';