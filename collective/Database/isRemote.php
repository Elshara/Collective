<?php
namespace Collective;

/**
 * Whether a folder lies on another computer, which pages reach over a network or through another program. Locks do not
 * work there reliably, so a file with data could be damaged.
 *
 *     $mounts = "/dev/sda1 / ext4 rw 0 0\nfiler:/homes /home nfs4 rw 0 0\nsshfs#x /mnt/my\\040files fuse.sshfs rw 0 0\n";
 *     [Database::isRemote('/srv/www', $mounts), Database::isRemote('/home/ada/www', $mounts), Database::isRemote('/homework', $mounts), Database::isRemote('/mnt/my files/x', $mounts)]  →  [false, true, false, true]
 */
return function (string $folder, ?string $mounts = null): bool {
    $mounts ??= (string) @file_get_contents('/proc/mounts');
    $folder = rtrim(realpath($folder) ?: $folder, '/') . '/';
    $found = ['', ''];
    foreach (explode("\n", $mounts) as $line) {
        [, $point, $type] = explode(' ', $line) + ['', '', ''];
        $point = rtrim(preg_replace_callback('/\\\\([0-7]{3})/', static fn ($code) => chr(octdec($code[1])), $point), '/') . '/';
        if ($type !== '' && str_starts_with($folder, $point) && strlen($point) >= strlen($found[0])) { $found = [$point, $type]; }
    }
    return (bool) preg_match('/^(?:nfs\d?|cifs|smb\d?|smbfs|afs|9p|virtiofs|ceph|lustre|beegfs|gpfs|glusterfs|ocfs2|gfs2|fuse(?!\.lxcfs)(?:blk)?(?:\..+)?)$/', $found[1]);
};
