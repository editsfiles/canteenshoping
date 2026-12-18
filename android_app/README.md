# College Canteen Android App

Native Android application built with Kotlin, Jetpack Compose, Material 3, Navigation Compose, ViewModel, Retrofit, OkHttp, Kotlin coroutines, and Coil.

## Requirements

- Android Studio with a compatible Android Gradle Plugin
- JDK 17 (use the Gradle JDK selected by Android Studio)
- Android SDK for compile/target API 34
- A running College Canteen PHP API over HTTPS for production

## Open the project

1. Open Android Studio.
2. Choose **Open** and select the `android_app/` directory.
3. Allow Gradle to sync.
4. Select an emulator or connected Android device.
5. Run the `app` configuration.

## API endpoint configuration

The API and image base URLs are generated into `BuildConfig` by `app/build.gradle`.

Default production endpoints currently point to:

- API: `https://canteenshoping.onrender.com/api/`
- Images: `https://canteenshoping.onrender.com/`

Override them without editing source code.

Using Gradle properties:

```properties
API_BASE_URL=https://your-domain.example/api/
IMAGE_BASE_URL=https://your-domain.example/
```

Or set environment variables named `API_BASE_URL` and `IMAGE_BASE_URL` before running Gradle.

For local XAMPP testing, use the Android emulator host address:

- API: `http://10.0.2.2/Canteenshoping/api/`
- Images: `http://10.0.2.2/Canteenshoping/`

A physical Android device must use the development computer's LAN IP address. Do not use a LAN IP or plain HTTP URL in a production release.

## Build a debug APK

From this directory:

On Windows:

```powershell
.\gradlew.bat assembleDebug
```

On macOS/Linux:

```bash
./gradlew assembleDebug
```

The debug APK is generated under:

`app/build/outputs/apk/debug/app-debug.apk`

Do not upload debug APKs or generated build outputs to the source repository.

## Build a production release

The release build is intentionally not signed with the Android debug key. Configure a private release signing configuration before publishing. Keep the keystore and passwords outside GitHub and provide them through protected CI secrets or a private local Gradle configuration.

Before publication, verify:

- The API and image URLs use HTTPS.
- The PHP deployment has `APP_TOKEN_SECRET` configured.
- `APP_ALLOWED_ORIGINS` contains the trusted website origins.
- UroPay, SMTP, and database environment variables are configured on the server.
- Registration, login, profile, order, and payment flows have been tested against the production-like API.

## Architecture

- `data/model/`: API and application models
- `data/remote/`: Retrofit service, API constants and network client
- `data/repository/`: data access abstractions
- `ui/`: Compose screens and UI components
- `viewmodel/`: screen state and business presentation logic

Refer to the root `docs/security-hardening.md` and `docs/production-roadmap.md` for server configuration and outstanding work.
