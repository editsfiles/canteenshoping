package com.collegecanteen.app.data.remote

import com.collegecanteen.app.BuildConfig

/**
 * Endpoints are injected by Gradle.
 * Debug builds target the Android emulator host.
 * Release builds must use deployed HTTPS URLs.
 */
object ApiConstants {
    const val BASE_URL = BuildConfig.API_BASE_URL
    const val IMAGE_BASE_URL = BuildConfig.IMAGE_BASE_URL
}
