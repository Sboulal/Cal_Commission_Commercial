import { ComponentFixture, TestBed } from '@angular/core/testing';
import { MyCommissions } from './my-commissions';

describe('MyCommissions', () => {
  let component: MyCommissions;
  let fixture: ComponentFixture<MyCommissions>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [MyCommissions],
    }).compileComponents();

    fixture = TestBed.createComponent(MyCommissions);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
