package bj.lcprest.mikhmon;

import android.app.Activity;
import android.content.Intent;
import android.os.Build;
import android.os.Bundle;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.FrameLayout;
import android.widget.TextView;

import java.net.InetSocketAddress;
import java.net.Socket;

public class MainActivity extends Activity {
    private static final String URL = "http://127.0.0.1:" + PhpService.PORT + "/";
    private WebView web;
    private TextView status;
    private int retries;

    @Override protected void onCreate(Bundle b) {
        super.onCreate(b);
        if (Build.VERSION.SDK_INT >= 33) {
            requestPermissions(new String[]{"android.permission.POST_NOTIFICATIONS"}, 1);
        }
        FrameLayout root = new FrameLayout(this);
        web = new WebView(this);
        status = new TextView(this);
        status.setGravity(Gravity.CENTER);
        status.setPadding(40, 40, 40, 40);
        ViewGroup.LayoutParams full = new ViewGroup.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT);
        root.addView(web, full);
        root.addView(status, full);
        setContentView(root);

        WebSettings s = web.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setUseWideViewPort(true);
        s.setLoadWithOverviewMode(true);
        s.setBuiltInZoomControls(true);
        s.setDisplayZoomControls(false);
        web.setWebViewClient(new WebViewClient() {
            @Override public void onPageFinished(WebView v, String url) {
                if (url != null && url.startsWith("http://127.0.0.1")) status.setVisibility(View.GONE);
            }
            @Override public void onReceivedError(WebView v, WebResourceRequest r, WebResourceError e) {
                if (!r.isForMainFrame()) return;
                if (retries++ < 15) {
                    v.postDelayed(() -> v.loadUrl(URL), 1500);
                } else {
                    showError("Connexion au serveur refusée.");
                }
            }
        });
        status.setOnClickListener(v -> start());

        Intent svc = new Intent(this, PhpService.class);
        if (Build.VERSION.SDK_INT >= 26) startForegroundService(svc); else startService(svc);
        start();
    }

    private void showError(String msg) {
        status.setVisibility(View.VISIBLE);
        status.setText(msg + "\n\n" + PhpService.lastLog(this) + "\n\n(Touchez l'écran pour réessayer)");
    }

    /** Attend que le serveur accepte les connexions (jusqu'à 2 minutes), puis charge la page. */
    private void start() {
        retries = 0;
        status.setVisibility(View.VISIBLE);
        status.setText("Démarrage de Mikhmon…\n(le premier lancement peut durer une minute)");
        new Thread(() -> {
            boolean ok = false;
            for (int i = 0; i < 400 && !ok; i++) {
                try (Socket sock = new Socket()) {
                    sock.connect(new InetSocketAddress("127.0.0.1", PhpService.PORT), 300);
                    ok = true;
                } catch (Exception e) {
                    try { Thread.sleep(300); } catch (InterruptedException ignored) { }
                }
            }
            final boolean up = ok;
            runOnUiThread(() -> {
                if (up) web.loadUrl(URL); else showError("Le serveur n'a pas démarré.");
            });
        }).start();
    }

    @Override public void onBackPressed() {
        if (web.canGoBack()) web.goBack(); else super.onBackPressed();
    }

    @Override protected void onDestroy() {
        if (isFinishing()) stopService(new Intent(this, PhpService.class));
        super.onDestroy();
    }
}
