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
Cookies.set('df_lead_tracker', df_gf_tracker.DFLeadTracker, {expires: parseInt(df_gf_tracker.cookieLife, 10) });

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
              document.getElementById(dfDeviceID + "_4").value = window.location.href;
          }

          if (typeof dataLayer != 'undefined') dataLayer.push({
              "deviceType": deviceinfo.device.type,
              "deviceBrowser": deviceinfo.browser.name,
              "deviceOS": deviceinfo.os.name,
              "currentURL": window.location.href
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