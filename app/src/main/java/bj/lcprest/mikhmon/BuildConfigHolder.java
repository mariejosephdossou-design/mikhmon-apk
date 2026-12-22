package bj.lcprest.mikhmon;

import android.content.Context;
import android.content.pm.PackageInfo;

final class BuildConfigHolder {
    private BuildConfigHolder() { }
    @SuppressWarnings("deprecation")
    static long versionCode(Context c) {
        try {
            PackageInfo p = c.getPackageManager().getPackageInfo(c.getPackageName(), 0);
            return p.versionCode;
        } catch (Exception e) { return 1; }
    }
}
