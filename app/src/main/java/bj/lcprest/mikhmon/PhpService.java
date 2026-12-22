package bj.lcprest.mikhmon;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Intent;
import android.content.pm.ServiceInfo;
import android.net.wifi.WifiManager;
import android.os.Build;
import android.os.IBinder;

import java.io.File;
import java.io.FileInputStream;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.util.Date;
import java.util.TimeZone;
import java.util.concurrent.atomic.AtomicBoolean;

public class PhpService extends Service {
    public static final int PORT = 8080;
    private static final String[] KEEP = {"config.php", "theme.php", "lang.php"};
    private volatile Process proc;
    private volatile boolean stopping;
    private final AtomicBoolean running = new AtomicBoolean(false);
    private WifiManager.MulticastLock lock;

    @Override public IBinder onBind(Intent i) { return null; }

    @Override public int onStartCommand(Intent intent, int flags, int startId) {
        startForegroundCompat();
        stopping = false;
        if (lock == null) {
            try {
                WifiManager wm = (WifiManager) getApplicationContext().getSystemService(WIFI_SERVICE);
                lock = wm.createMulticastLock("mikhmon");
                lock.setReferenceCounted(false);
                lock.acquire();
            } catch (Exception e) { log("MulticastLock: " + e); }
        }
        if (running.compareAndSet(false, true)) {
            new Thread(this::supervise, "php-server").start();
        }
        return START_STICKY;
    }

    private void startForegroundCompat() {
        NotificationManager nm = (NotificationManager) getSystemService(NOTIFICATION_SERVICE);
        if (Build.VERSION.SDK_INT >= 26) {
            nm.createNotificationChannel(new NotificationChannel("mikhmon", "Serveur Mikhmon",
                    NotificationManager.IMPORTANCE_LOW));
        }
        PendingIntent pi = PendingIntent.getActivity(this, 0, new Intent(this, MainActivity.class),
                PendingIntent.FLAG_IMMUTABLE);
        Notification.Builder b = Build.VERSION.SDK_INT >= 26
                ? new Notification.Builder(this, "mikhmon") : new Notification.Builder(this);
        Notification n = b.setContentTitle("Mikhmon AI1").setContentText("Serveur actif sur 127.0.0.1:" + PORT)
                .setSmallIcon(android.R.drawable.ic_dialog_info).setContentIntent(pi).setOngoing(true).build();
        if (Build.VERSION.SDK_INT >= 34) {
            startForeground(1, n, ServiceInfo.FOREGROUND_SERVICE_TYPE_SPECIAL_USE);
        } else {
            startForeground(1, n);
        }
    }

    /** Installe les fichiers, lance PHP et le relance s'il s'arrête de lui-même. */
    private void supervise() {
        try {
            File www = new File(getFilesDir(), "www");
            long t0 = System.currentTimeMillis();
            install(www);
            log("Fichiers prêts (" + (System.currentTimeMillis() - t0) + " ms)");
            File tmp = new File(getFilesDir(), "tmp");
            tmp.mkdirs();
            String php = getApplicationInfo().nativeLibraryDir + "/libphp.so";
            for (int essai = 1; essai <= 20 && !stopping; essai++) {
                ProcessBuilder pb = new ProcessBuilder(php,
                        "-d", "error_reporting=0", "-d", "display_errors=0",
                        "-d", "session.save_path=" + tmp.getPath(),
                        "-d", "sys_temp_dir=" + tmp.getPath(),
                        "-d", "date.timezone=" + TimeZone.getDefault().getID(),
                        "-S", "127.0.0.1:" + PORT, "-t", www.getPath());
                pb.directory(www);
                pb.environment().put("TMPDIR", tmp.getPath());
                pb.environment().put("HOME", getFilesDir().getPath());
                pb.redirectErrorStream(true);
                pb.redirectOutput(ProcessBuilder.Redirect.appendTo(new File(getFilesDir(), "server.log")));
                log("Lancement de PHP (essai " + essai + ")");
                proc = pb.start();
                int code = proc.waitFor();
                log("PHP arrêté, code " + code);
                if (stopping) break;
                Thread.sleep(1000);
            }
        } catch (Exception e) {
            log("ERREUR: " + e);
        } finally {
            running.set(false);
        }
    }

    private void log(String m) {
        try (OutputStream o = new FileOutputStream(new File(getFilesDir(), "app.log"), true)) {
            o.write((new Date() + "  " + m + "\n").getBytes());
        } catch (IOException ignored) { }
    }

    /** Copie les fichiers web depuis l'APK (première exécution et à chaque mise à jour). */
    private void install(File www) throws IOException {
        File stamp = new File(getFilesDir(), ".version");
        String v = String.valueOf(BuildConfigHolder.versionCode(this));
        if (www.exists() && stamp.exists() && v.equals(readAll(stamp).trim())) return;
        log("Installation des fichiers (version " + v + ")…");
        File keepDir = new File(getFilesDir(), "keep");
        deleteRec(keepDir);
        keepDir.mkdirs();
        File inc = new File(www, "include");
        for (String k : KEEP) {
            File f = new File(inc, k);
            if (f.exists()) copyFile(f, new File(keepDir, k));
        }
        deleteRec(www);
        copyAsset("www", www);
        for (String k : KEEP) {
            File f = new File(keepDir, k);
            if (f.exists()) copyFile(f, new File(inc, k));
        }
        deleteRec(keepDir);
        try (OutputStream o = new FileOutputStream(stamp)) { o.write(v.getBytes()); }
    }

    private void copyAsset(String path, File dest) throws IOException {
        String[] kids = getAssets().list(path);
        if (kids != null && kids.length > 0) {
            dest.mkdirs();
            for (String k : kids) copyAsset(path + "/" + k, new File(dest, k));
            return;
        }
        try (InputStream in = getAssets().open(path)) {
            dest.getParentFile().mkdirs();
            try (OutputStream out = new FileOutputStream(dest)) { pipe(in, out); }
        } catch (IOException e) {
            dest.mkdirs(); // dossier vide
        }
    }

    private static void copyFile(File a, File b) throws IOException {
        b.getParentFile().mkdirs();
        try (InputStream in = new FileInputStream(a); OutputStream out = new FileOutputStream(b)) { pipe(in, out); }
    }

    private static void pipe(InputStream in, OutputStream out) throws IOException {
        byte[] buf = new byte[16384];
        int n;
        while ((n = in.read(buf)) > 0) out.write(buf, 0, n);
    }

    private static String readAll(File f) throws IOException {
        try (InputStream in = new FileInputStream(f)) {
            java.io.ByteArrayOutputStream o = new java.io.ByteArrayOutputStream();
            pipe(in, o);
            return o.toString();
        }
    }

    private static void deleteRec(File f) {
        if (f == null || !f.exists()) return;
        File[] kids = f.listFiles();
        if (kids != null) for (File k : kids) deleteRec(k);
        f.delete();
    }

    private static String tail(java.io.File f, int n) {
        try {
            String s = readAll(f);
            return s.length() > n ? s.substring(s.length() - n) : s;
        } catch (Exception e) { return "(vide)"; }
    }

    public static String lastLog(android.content.Context c) {
        return "-- application --\n" + tail(new File(c.getFilesDir(), "app.log"), 900)
                + "\n-- serveur PHP --\n" + tail(new File(c.getFilesDir(), "server.log"), 900);
    }

    @Override public void onDestroy() {
        stopping = true;
        Process p = proc;
        if (p != null) p.destroy();
        if (lock != null && lock.isHeld()) lock.release();
        super.onDestroy();
    }
}
