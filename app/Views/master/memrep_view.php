<section id="learn" class="py-5">
    <div class="container">
        <div class="row mt-5 pt-3">
            <div class="col-lg-8 offset-lg-1">
              <h3 class="mb-3">Membership Report</h3>
              <?php if (! empty($report_saved)) { ?>
              <div class="alert alert-success alert-dismissible fade show" role="alert">
                Membership report saved to the database.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
              <?php } ?>
              <div class="table-responsive">
                <table class="table table-hover">
                  <tbody>
                    <tr>
                      <td>Paying Members (Current, Individual and Students)</td>
                      <td><a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#payingMembersModal"><?php echo (int) $paying_members; ?></a></td>
                    </tr>
                    <tr>
                      <td>All Current Members incl. Family and Additional Members</td>
                      <td><a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#allCurrentMembersModal"><?php echo (int) $all_current_members; ?></a></td>
                    </tr>
                    <tr>
                      <td>New Members Last 30 Days</td>
                      <td><a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#newMembers30Modal"><?php echo (int) $new_members_30; ?></a></td>
                    </tr>
                    <tr>
                      <td>New Members this Year</td>
                      <td><a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#newMembersYearModal"><?php echo (int) $new_members_year; ?></a></td>
                    </tr>
                    <tr>
                      <td>Members Past Due</td>
                      <td><a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#pastDueMembersModal"><?php echo (int) $past_due_members; ?></a></td>
                    </tr>
                    <tr>
                      <td>Honorary Members</td>
                      <td><a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#honoraryMembersModal"><?php echo (int) $honorary_members; ?></a></td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <form action="<?php echo base_url() . 'index.php/master-mem-rep-save'; ?>" method="post" class="mt-3">
                <input type="hidden" name="paying_members" value="<?php echo (int) $paying_members; ?>">
                <input type="hidden" name="all_current_members" value="<?php echo (int) $all_current_members; ?>">
                <input type="hidden" name="new_members_30" value="<?php echo (int) $new_members_30; ?>">
                <input type="hidden" name="new_members_year" value="<?php echo (int) $new_members_year; ?>">
                <input type="hidden" name="past_due_members" value="<?php echo (int) $past_due_members; ?>">
                <input type="hidden" name="honorary_members" value="<?php echo (int) $honorary_members; ?>">
                <button type="submit" class="btn btn-secondary">Save Report to Database</button>
              </form>
            </div>
        </div>
    </div>
</section>
<?php
$reportModals = [
    ['id' => 'payingMembersModal', 'title' => 'Paying Members (Current, Individual and Students)', 'members' => $paying_member_list ?? []],
    ['id' => 'allCurrentMembersModal', 'title' => 'All Current Members incl. Family and Additional Members', 'members' => $all_current_member_list ?? []],
    ['id' => 'newMembers30Modal', 'title' => 'New Members Last 30 Days', 'members' => $new_members_30_list ?? []],
    ['id' => 'newMembersYearModal', 'title' => 'New Members this Year', 'members' => $new_members_year_list ?? []],
    ['id' => 'pastDueMembersModal', 'title' => 'Members Past Due', 'members' => $past_due_member_list ?? []],
    ['id' => 'honoraryMembersModal', 'title' => 'Honorary Members', 'members' => $honorary_member_list ?? []],
];
foreach ($reportModals as $modal) {
?>
<div class="modal fade" id="<?php echo esc($modal['id']); ?>" tabindex="-1" aria-labelledby="<?php echo esc($modal['id']); ?>Label" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="<?php echo esc($modal['id']); ?>Label"><?php echo esc($modal['title']); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="table-responsive">
          <table class="table table-hover table-bordered">
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Callsign</th>
                <th>Pay Date</th>
              </tr>
            </thead>
            <tbody>
            <?php if (! empty($modal['members'])) {
                foreach ($modal['members'] as $mem) { ?>
              <tr>
                <td><?php echo esc(trim(($mem['fname'] ?? '') . ' ' . ($mem['lname'] ?? ''))); ?></td>
                <td><?php echo esc($mem['email'] ?? ''); ?></td>
                <td><?php echo esc($mem['callsign'] ?? ''); ?></td>
                <td><?php echo esc(format_member_date($mem['paym_date'] ?? null)); ?></td>
              </tr>
            <?php }
            } else { ?>
              <tr>
                <td colspan="4">No members found.</td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<?php } ?>
