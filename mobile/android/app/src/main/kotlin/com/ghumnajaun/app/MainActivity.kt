package com.ghumnajaun.app

import android.os.Bundle
import com.google.firebase.FirebaseApp
import com.google.firebase.analytics.FirebaseAnalytics
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel

class MainActivity : FlutterActivity() {
    private var analyticsEnabled = false

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        MethodChannel(
            flutterEngine.dartExecutor.binaryMessenger,
            "com.ghumnajaun.app/analytics"
        ).setMethodCallHandler { call, result ->
            try {
                if (FirebaseApp.getApps(applicationContext).isEmpty()) {
                    result.error("unavailable", "Firebase is not configured", null)
                    return@setMethodCallHandler
                }
                val analytics = FirebaseAnalytics.getInstance(applicationContext)
                when (call.method) {
                    "configure" -> {
                        val enabled = call.arguments as? Boolean ?: false
                        analyticsEnabled = false
                        if (!enabled) analytics.setAnalyticsCollectionEnabled(false)
                        analytics.setConsent(mapOf(
                            FirebaseAnalytics.ConsentType.ANALYTICS_STORAGE to
                                if (enabled) FirebaseAnalytics.ConsentStatus.GRANTED
                                else FirebaseAnalytics.ConsentStatus.DENIED,
                            FirebaseAnalytics.ConsentType.AD_STORAGE to FirebaseAnalytics.ConsentStatus.DENIED,
                            FirebaseAnalytics.ConsentType.AD_USER_DATA to FirebaseAnalytics.ConsentStatus.DENIED,
                            FirebaseAnalytics.ConsentType.AD_PERSONALIZATION to FirebaseAnalytics.ConsentStatus.DENIED
                        ))
                        if (enabled) {
                            analytics.setAnalyticsCollectionEnabled(true)
                            analyticsEnabled = true
                        }
                        result.success(null)
                    }
                    "logEvent" -> {
                        val name = call.argument<String>("name")
                        val parameters = call.argument<Map<String, Any>>("parameters") ?: emptyMap()
                        val allowed = when (name) {
                            "screen_view" -> setOf("screen_name", "screen_class")
                            "destination_view", "article_view", "destination_save", "destination_unsave", "get_directions" ->
                                setOf("content_id", "content_title")
                            "content_search" -> setOf("search_scope", "first_page_count")
                            else -> emptySet()
                        }
                        if (analyticsEnabled && name != null && allowed.isNotEmpty()) {
                            val bundle = Bundle()
                            for ((key, value) in parameters) {
                                if (key !in allowed && key != "content_language") continue
                                when (value) {
                                    is String -> bundle.putString(key, value.take(100))
                                    is Int -> bundle.putLong(key, value.toLong())
                                    is Long -> bundle.putLong(key, value)
                                }
                            }
                            analytics.logEvent(name, bundle)
                        }
                        result.success(null)
                    }
                    else -> result.notImplemented()
                }
            } catch (e: Exception) {
                analyticsEnabled = false
                result.error("analytics_error", "Analytics could not be configured", null)
            }
        }
    }
}
