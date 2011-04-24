<?php
//START HipHop build

require_once("bots/NeonServ.class.php");
require_once("bots/NeonSpam.class.php");



require_once("cmd/cmd_a.class.php");
cmd_a::init();

require_once("cmd/cmd_addban.class.php");
cmd_addban::init();

require_once("cmd/cmd_adduser.class.php");
cmd_adduser::init();

require_once("cmd/cmd_ban.class.php");
cmd_ban::init();

require_once("cmd/cmd_bind.class.php");
cmd_bind::init();

require_once("cmd/cmd_clvl.class.php");
cmd_clvl::init();

require_once("cmd/cmd_command.class.php");
cmd_command::init();

require_once("cmd/cmd_delban.class.php");
cmd_delban::init();

require_once("cmd/cmd_delme.class.php");
cmd_delme::init();

require_once("cmd/cmd_deluser.class.php");
cmd_deluser::init();

require_once("cmd/cmd_deop.class.php");
cmd_deop::init();

require_once("cmd/cmd_devoice.class.php");
cmd_devoice::init();

require_once("cmd/cmd_down.class.php");
cmd_down::init();

require_once("cmd/cmd_downall.class.php");
cmd_downall::init();

require_once("cmd/cmd_events.class.php");
cmd_events::init();

require_once("cmd/cmd_giveowner.class.php");
cmd_giveowner::init();

require_once("cmd/cmd_god.class.php");
cmd_god::init();

require_once("cmd/cmd_help.class.php");
cmd_help::init();

require_once("cmd/cmd_info.class.php");
cmd_info::init();

require_once("cmd/cmd_invite.class.php");
cmd_invite::init();

require_once("cmd/cmd_kick.class.php");
cmd_kick::init();

require_once("cmd/cmd_kickban.class.php");
cmd_kickban::init();

require_once("cmd/cmd_mdeluser.class.php");
cmd_mdeluser::init();

require_once("cmd/cmd_mode.class.php");
cmd_mode::init();

require_once("cmd/cmd_myaccess.class.php");
cmd_myaccess::init();

require_once("cmd/cmd_netinfo.class.php");
cmd_netinfo::init();

require_once("cmd/cmd_op.class.php");
cmd_op::init();

require_once("cmd/cmd_peek.class.php");
cmd_peek::init();

require_once("cmd/cmd_register.class.php");
cmd_register::init();

require_once("cmd/cmd_resync.class.php");
cmd_resync::init();

require_once("cmd/cmd_seen.class.php");
cmd_seen::init();

require_once("cmd/cmd_set.class.php");
cmd_set::init();

require_once("cmd/cmd_setaccess.class.php");
cmd_setaccess::init();

require_once("cmd/cmd_showban.class.php");
cmd_showban::init();

require_once("cmd/cmd_showcommands.class.php");
cmd_showcommands::init();

require_once("cmd/cmd_ss_set.class.php");
cmd_ss_set::init();

require_once("cmd/cmd_suspend.class.php");
cmd_suspend::init();

require_once("cmd/cmd_timeban.class.php");
cmd_timeban::init();

require_once("cmd/cmd_trim.class.php");
cmd_trim::init();

require_once("cmd/cmd_unban.class.php");
cmd_unban::init();

require_once("cmd/cmd_unbanall.class.php");
cmd_unbanall::init();

require_once("cmd/cmd_unbanme.class.php");
cmd_unbanme::init();

require_once("cmd/cmd_unbind.class.php");
cmd_unbind::init();

require_once("cmd/cmd_unregister.class.php");
cmd_unregister::init();

require_once("cmd/cmd_unsuspend.class.php");
cmd_unsuspend::init();

require_once("cmd/cmd_up.class.php");
cmd_up::init();

require_once("cmd/cmd_upall.class.php");
cmd_upall::init();

require_once("cmd/cmd_users.class.php");
cmd_users::init();

require_once("cmd/cmd_uset.class.php");
cmd_uset::init();

require_once("cmd/cmd_version.class.php");
cmd_version::init();

require_once("cmd/cmd_voice.class.php");
cmd_voice::init();

require_once("cmd/cmd_voiceall.class.php");
cmd_voiceall::init();

require_once("cmd/cmd_wipeinfo.class.php");
cmd_wipeinfo::init();

require_once("cmd/cmd_xChronoSx.class.php");
cmd_xChronoSx::init();

//END HipHop build
?>